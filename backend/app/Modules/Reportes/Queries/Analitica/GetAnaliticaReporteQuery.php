<?php

namespace App\Modules\Reportes\Queries\Analitica;

use App\Models\User;
use App\Modules\AgendaTurnos\Contracts\ActividadTurnosReporteContract;
use App\Modules\CatalogoServicios\Contracts\CatalogoServiciosDirectoryContract;
use App\Modules\InscripcionesAtenciones\Contracts\EntidadesPendientesReporteContract;
use App\Modules\Organizacion\Contracts\BranchDirectoryContract;
use App\Modules\Pagos\Contracts\Analitica\AnaliticaIngresosContract;
use App\Modules\Profesionales\Contracts\ProfessionalDirectoryContract;
use App\Modules\Reportes\Enums\DimensionAnalitica;
use App\Modules\Reportes\Exceptions\RangoReporteMuyGrandeException;
use App\Modules\Reportes\Support\Analitica\AnaliticaScopeResolver;
use App\Modules\Reportes\Support\ReportesSettings;
use Carbon\CarbonImmutable;
use Illuminate\Validation\ValidationException;

/**
 * Reporte analítico 9.4 — servicio, profesional y sucursal.
 *
 * Compone los agregados de Pagos, Agenda e Inscripciones. No incluye datos
 * clínicos; solo métricas operativas y financieras.
 */
final class GetAnaliticaReporteQuery
{
    private const METRICAS = [
        'ingresos_brutos',
        'anulaciones',
        'ingresos_netos',
        'inscripciones',
        'sesiones_programadas',
        'sesiones_atendidas',
        'sesiones_faltadas',
        'sesiones_canceladas',
        'sesiones_pendientes',
        'sesiones_reprogramadas',
        'porcentaje_asistencia',
    ];

    private const MONTOS = ['ingresos_brutos', 'anulaciones', 'ingresos_netos'];

    public function __construct(
        private readonly AnaliticaScopeResolver $scope,
        private readonly AnaliticaIngresosContract $ingresos,
        private readonly EntidadesPendientesReporteContract $entidades,
        private readonly ActividadTurnosReporteContract $actividad,
        private readonly CatalogoServiciosDirectoryContract $catalogo,
        private readonly ProfessionalDirectoryContract $profesionales,
        private readonly BranchDirectoryContract $sucursales,
        private readonly ReportesSettings $settings,
    ) {}

    /**
     * @param  array<string, mixed>  $filtros
     * @return array<string, mixed>
     */
    public function __invoke(array $filtros, User $actor): array
    {
        $sucursalSolicitada = isset($filtros['sucursal_id']) && $filtros['sucursal_id'] !== ''
            ? (int) $filtros['sucursal_id']
            : null;

        $scope = ($this->scope)($actor, $sucursalSolicitada);
        $dimension = DimensionAnalitica::from((string) ($filtros['agrupacion'] ?? 'servicio'));
        $zona = $this->settings->zona();
        $desde = (string) $filtros['periodo_desde'];
        $hasta = (string) $filtros['periodo_hasta'];
        $this->validarRango($desde, $hasta);

        $comparar = (bool) ($filtros['comparar'] ?? false);
        $comparacion = null;

        if ($comparar) {
            $compararDesde = (string) ($filtros['comparar_desde'] ?? '');
            $compararHasta = (string) ($filtros['comparar_hasta'] ?? '');

            if ($compararDesde === '' || $compararHasta === '') {
                throw ValidationException::withMessages([
                    'comparar_desde' => 'Completá el período anterior para comparar.',
                ]);
            }

            $this->validarRango($compararDesde, $compararHasta);
            $comparacion = ['desde' => $compararDesde, 'hasta' => $compararHasta];
        }

        $actual = $this->periodoMetricas($scope, $dimension, $zona, $desde, $hasta, $filtros);
        $anterior = $comparacion === null
            ? null
            : $this->periodoMetricas(
                $scope,
                $dimension,
                $zona,
                $comparacion['desde'],
                $comparacion['hasta'],
                $filtros,
            );

        $claves = array_keys($actual['filas']);

        if ($anterior !== null) {
            $claves = array_unique(array_merge($claves, array_keys($anterior['filas'])));
        }

        sort($claves);

        $etiquetas = $this->etiquetas($dimension, $claves);
        $filas = [];

        foreach ($claves as $clave) {
            $filaActual = $actual['filas'][$clave] ?? $this->vacia();
            $fila = [
                'clave' => (int) $clave,
                'etiqueta' => $etiquetas[(int) $clave] ?? $this->fallback($dimension, (int) $clave),
                ...$filaActual,
            ];

            if ($anterior !== null) {
                $filaAnterior = $anterior['filas'][$clave] ?? $this->vacia();
                $fila['comparacion'] = [
                    'anterior' => $filaAnterior,
                    'variacion' => $this->variaciones($filaActual, $filaAnterior),
                ];
            }

            $filas[] = $fila;
        }

        usort($filas, [$this, 'ordenar']);

        $resumen = $this->resumen($actual['filas'], $actual['inscripciones_total']);
        $respuesta = [
            'agrupacion' => $dimension->value,
            'agrupacion_label' => $dimension->label(),
            'periodo' => ['desde' => $desde, 'hasta' => $hasta],
            'comparacion' => $comparacion,
            'filas' => $filas,
            'resumen' => $resumen,
            'moneda' => $this->settings->moneda(),
            'moneda_simbolo' => $this->settings->simboloMoneda(),
            'centro' => $this->settings->centro(),
            'hoy' => now($zona)->toDateString(),
        ];

        if ($anterior !== null) {
            $resumenAnterior = $this->resumen($anterior['filas'], $anterior['inscripciones_total']);
            $respuesta['resumen_anterior'] = $resumenAnterior;
            $respuesta['comparacion_resumen'] = [
                'anterior' => $resumenAnterior,
                'variacion' => $this->variaciones($resumen, $resumenAnterior),
            ];
        }

        return $respuesta;
    }

    /**
     * @param  array<string, mixed>  $scope
     * @param  array<string, mixed>  $filtros
     * @return array{filas:array<int, array<string, mixed>>, inscripciones_total:int}
     */
    private function periodoMetricas(
        array $scope,
        DimensionAnalitica $dimension,
        string $zona,
        string $desde,
        string $hasta,
        array $filtros,
    ): array {
        $filas = [];

        if ($dimension === DimensionAnalitica::SUCURSAL) {
            foreach ($scope['sucursalIds'] as $sucursalId) {
                $filas[(int) $sucursalId] = $this->vacia();
            }
        }

        foreach ($this->ingresos->ingresosPorDimension(
            sucursalIds: $scope['sucursalIds'],
            desde: $desde,
            hasta: $hasta,
            zona: $zona,
            dimension: $dimension->value,
            filtros: $filtros,
        ) as $ingreso) {
            $clave = $dimension === DimensionAnalitica::SUCURSAL
                ? (int) $ingreso['sucursal_id']
                : (int) $ingreso['clave'];

            $filas[$clave] ??= $this->vacia();
            $filas[$clave]['ingresos_brutos'] = bcadd(
                $filas[$clave]['ingresos_brutos'],
                $ingreso['bruto'],
                2,
            );
            $filas[$clave]['anulaciones'] = bcadd(
                $filas[$clave]['anulaciones'],
                $ingreso['anulado'],
                2,
            );
            $filas[$clave]['ingresos_netos'] = bcadd(
                $filas[$clave]['ingresos_netos'],
                $ingreso['neto'],
                2,
            );
        }

        $inscripcionesTotal = 0;

        foreach ($this->entidades->conInicioEn($scope['sucursalIds'], $desde, $hasta) as $entidad) {
            if (in_array((string) $entidad['estado'], ['retirada', 'retirado'], true)) {
                continue;
            }

            if (! empty($filtros['servicio_id']) && (int) $entidad['servicio_id'] !== (int) $filtros['servicio_id']) {
                continue;
            }

            $inscripcionesTotal++;

            if ($dimension === DimensionAnalitica::PROFESIONAL) {
                continue;
            }

            $clave = $dimension === DimensionAnalitica::SERVICIO
                ? (int) $entidad['servicio_id']
                : (int) $entidad['sucursal_id'];

            $filas[$clave] ??= $this->vacia();
            $filas[$clave]['inscripciones']++;
        }

        foreach ($this->actividad->agregar(
            sucursalIds: $scope['sucursalIds'],
            desde: $desde,
            hasta: $hasta,
            dimension: $dimension->value,
            filtros: $filtros,
        ) as $turno) {
            $clave = $dimension === DimensionAnalitica::SUCURSAL
                ? (int) $turno['sucursal_id']
                : (int) $turno['clave'];

            $filas[$clave] ??= $this->vacia();
            $filas[$clave]['sesiones_programadas'] += (int) $turno['programados'];
            $filas[$clave]['sesiones_atendidas'] += (int) $turno['atendidos'];
            $filas[$clave]['sesiones_faltadas'] += (int) $turno['faltados'];
            $filas[$clave]['sesiones_canceladas'] += (int) $turno['cancelados'];
            $filas[$clave]['sesiones_pendientes'] += (int) $turno['pendientes'];
            $filas[$clave]['sesiones_reprogramadas'] += (int) $turno['reprogramados'];
        }

        foreach ($filas as &$fila) {
            $fila['porcentaje_asistencia'] = $this->porcentaje(
                $fila['sesiones_atendidas'],
                $fila['sesiones_faltadas'],
            );
        }
        unset($fila);

        return [
            'filas' => $filas,
            'inscripciones_total' => $inscripcionesTotal,
        ];
    }

    /**
     * @param  list<int|string>  $claves
     * @return array<int, string>
     */
    private function etiquetas(DimensionAnalitica $dimension, array $claves): array
    {
        $ids = array_values(array_filter(
            array_map(static fn (int|string $clave): int => (int) $clave, $claves),
            static fn (int $id): bool => $id > 0,
        ));

        if ($dimension === DimensionAnalitica::SERVICIO) {
            $nombres = [];

            foreach ($this->catalogo->servicios(null, null, false) as $servicio) {
                $nombres[(int) $servicio->id] = (string) $servicio->nombre;
            }

            return $nombres + [0 => 'Sin servicio'];
        }

        if ($dimension === DimensionAnalitica::PROFESIONAL) {
            return $this->profesionales->nombres($ids) + [0 => 'Sin profesional'];
        }

        $nombres = [];

        foreach ($this->sucursales->resumenes($ids) as $id => $sucursal) {
            $nombres[(int) $id] = (string) $sucursal->nombre;
        }

        return $nombres;
    }

    /**
     * @param  array<int, array<string, mixed>>  $filas
     * @return array<string, mixed>
     */
    private function resumen(array $filas, int $inscripcionesTotal): array
    {
        $resumen = $this->vacia();

        foreach ($filas as $fila) {
            foreach (self::METRICAS as $metrica) {
                if (in_array($metrica, self::MONTOS, true)) {
                    $resumen[$metrica] = bcadd((string) $resumen[$metrica], (string) $fila[$metrica], 2);
                } elseif ($metrica !== 'porcentaje_asistencia') {
                    $resumen[$metrica] += (int) $fila[$metrica];
                }
            }
        }

        $resumen['inscripciones'] = $inscripcionesTotal;
        $resumen['porcentaje_asistencia'] = $this->porcentaje(
            $resumen['sesiones_atendidas'],
            $resumen['sesiones_faltadas'],
        );

        return $resumen;
    }

    /**
     * @return array<string, mixed>
     */
    private function vacia(): array
    {
        return [
            'ingresos_brutos' => '0.00',
            'anulaciones' => '0.00',
            'ingresos_netos' => '0.00',
            'inscripciones' => 0,
            'sesiones_programadas' => 0,
            'sesiones_atendidas' => 0,
            'sesiones_faltadas' => 0,
            'sesiones_canceladas' => 0,
            'sesiones_pendientes' => 0,
            'sesiones_reprogramadas' => 0,
            'porcentaje_asistencia' => 0.0,
        ];
    }

    /**
     * @param  array<string, mixed>  $actual
     * @param  array<string, mixed>  $anterior
     * @return array<string, array{absoluta:mixed, porcentaje:?float}>
     */
    private function variaciones(array $actual, array $anterior): array
    {
        $resultado = [];

        foreach (self::METRICAS as $metrica) {
            if (in_array($metrica, self::MONTOS, true)) {
                $diferencia = bcsub((string) $actual[$metrica], (string) $anterior[$metrica], 2);
                $porcentaje = bccomp((string) $anterior[$metrica], '0', 2) === 0
                    ? null
                    : round((float) bcdiv($diferencia, (string) $anterior[$metrica], 6) * 100, 2);

                $resultado[$metrica] = ['absoluta' => $diferencia, 'porcentaje' => $porcentaje];

                continue;
            }

            if ($metrica === 'porcentaje_asistencia') {
                $resultado[$metrica] = [
                    'absoluta' => round((float) $actual[$metrica] - (float) $anterior[$metrica], 2),
                    'porcentaje' => null,
                ];

                continue;
            }

            $diferencia = (int) $actual[$metrica] - (int) $anterior[$metrica];
            $resultado[$metrica] = [
                'absoluta' => $diferencia,
                'porcentaje' => (int) $anterior[$metrica] === 0
                    ? null
                    : round(($diferencia / (int) $anterior[$metrica]) * 100, 2),
            ];
        }

        return $resultado;
    }

    private function porcentaje(int $atendidos, int $faltados): float
    {
        $total = $atendidos + $faltados;

        return $total === 0 ? 0.0 : round(($atendidos / $total) * 100, 2);
    }

    private function validarRango(string $desde, string $hasta): void
    {
        $inicio = CarbonImmutable::parse($desde)->startOfDay();
        $fin = CarbonImmutable::parse($hasta)->startOfDay();

        if ($fin->lessThan($inicio)) {
            throw ValidationException::withMessages([
                'periodo_hasta' => 'La fecha “hasta” no puede ser anterior a “desde”.',
            ]);
        }

        $dias = (int) $inicio->diffInDays($fin) + 1;
        $maximo = (int) config('reportes.max_rango_dias', 366);

        if ($dias > $maximo) {
            throw new RangoReporteMuyGrandeException;
        }
    }

    private function fallback(DimensionAnalitica $dimension, int $clave): string
    {
        return match ($dimension) {
            DimensionAnalitica::SERVICIO => 'Servicio #'.$clave,
            DimensionAnalitica::PROFESIONAL => 'Profesional #'.$clave,
            DimensionAnalitica::SUCURSAL => 'Sucursal #'.$clave,
        };
    }

    /**
     * @param  array<string, mixed>  $a
     * @param  array<string, mixed>  $b
     */
    public function ordenar(array $a, array $b): int
    {
        $comparacion = bccomp(
            (string) $b['ingresos_netos'],
            (string) $a['ingresos_netos'],
            2,
        );

        if ($comparacion !== 0) {
            return $comparacion;
        }

        return strcmp((string) $a['etiqueta'], (string) $b['etiqueta']);
    }
}
