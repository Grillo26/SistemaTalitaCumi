<?php

namespace App\Modules\Reportes\Queries\Vencimientos;

use App\Models\User;
use App\Modules\InscripcionesAtenciones\Contracts\EntidadesVencidasReporteContract;
use App\Modules\InscripcionesAtenciones\Enums\TipoEntidadVigencia;
use App\Modules\InscripcionesAtenciones\Support\VigenciaPermission;
use App\Modules\Reportes\Support\ReportesSettings;
use App\Modules\Reportes\Support\Vencimientos\VencimientoFecha;
use App\Modules\Reportes\Support\Vencimientos\VencimientoScopeResolver;
use App\Modules\Reportes\Support\Vencimientos\VencimientoSettings;
use App\Modules\Reportes\Support\Vencimientos\VencimientoTipos;

/**
 * Reporte 9.3 — inscripciones y paquetes vencidos o por vencer.
 *
 * Clasifica en PHP para compartir el mismo criterio de fechas entre estados,
 * resumen y exportación. El resumen se calcula antes de los filtros de estado
 * y renovación para que los contadores conserven el panorama completo.
 */
final class GetVencimientosReporteQuery
{
    public function __construct(
        private readonly VencimientoScopeResolver $scope,
        private readonly VencimientoSettings $settings,
        private readonly EntidadesVencidasReporteContract $entidades,
        private readonly ReportesSettings $reportes,
    ) {}

    /**
     * @param  array<string, mixed>  $filtros
     * @return array<string, mixed>
     */
    public function __invoke(
        array $filtros,
        User $actor,
        int $page = 1,
        int $perPage = 25,
        bool $todos = false,
    ): array {
        $sucursalSolicitada = isset($filtros['sucursal_id']) && $filtros['sucursal_id'] !== ''
            ? (int) $filtros['sucursal_id']
            : null;

        $scope = ($this->scope)($actor, $sucursalSolicitada);
        $hoy = $this->settings->hoy();
        $ventana = $this->settings->ventanaDias();
        $limite = $this->settings->limite($hoy, $ventana);
        $tipos = VencimientoTipos::permitidos($actor);

        $filas = [];

        if ($tipos !== []) {
            $filas = $this->entidades->listar(
                sucursalIds: $scope['sucursalIds'],
                tiposPermitidos: $tipos,
                filtros: $filtros,
                limite: $limite,
            );

            $filas = $this->clasificar($filas, $hoy, $ventana, $actor);
        }

        $resumen = $this->resumen($filas);
        $filas = $this->aplicarFiltros($filas, $filtros);
        usort($filas, [$this, 'ordenar']);

        $total = count($filas);
        $perPage = max(1, min($perPage, 50));
        $page = max(1, $page);
        $ultimaPagina = max(1, (int) ceil($total / $perPage));
        $page = min($page, $ultimaPagina);

        $data = $todos
            ? $filas
            : array_slice($filas, ($page - 1) * $perPage, $perPage);

        return [
            'data' => array_values($data),
            'resumen' => $resumen,
            'meta' => [
                'current_page' => $page,
                'last_page' => $ultimaPagina,
                'per_page' => $perPage,
                'total' => $total,
                'from' => $total === 0 ? 0 : (($page - 1) * $perPage) + 1,
                'to' => min($page * $perPage, $total),
            ],
            'links' => [],
            'ventana_dias' => $ventana,
            'hoy' => $hoy,
            'moneda' => $this->reportes->moneda(),
            'moneda_simbolo' => $this->reportes->simboloMoneda(),
            'centro' => $this->reportes->centro(),
            'sucursal_id' => $scope['sucursalId'],
            'consolidado' => $scope['consolidado'],
            'tipos' => $tipos,
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $filas
     * @return list<array<string, mixed>>
     */
    private function clasificar(array $filas, string $hoy, int $ventana, User $actor): array
    {
        $resultado = [];

        foreach ($filas as $fila) {
            $dias = VencimientoFecha::dias((string) $fila['fecha_fin'], $hoy);

            if ($dias < 0) {
                $estado = 'vencida';
            } elseif ($dias <= $ventana && ! $fila['renovada']) {
                $estado = 'por_vencer';
            } else {
                continue;
            }

            $tipo = TipoEntidadVigencia::from((string) $fila['tipo_entidad']);
            $puedeVer = $actor->can(VigenciaPermission::viewFor($tipo));
            $puedeRenovar = $actor->can(VigenciaPermission::renewFor($tipo))
                && ! $fila['retirada']
                && ! $fila['renovada']
                && $fila['paciente_estado'] === 'activo'
                && $fila['servicio_activo']
                && ($fila['sala_activo'] ?? true);

            $resultado[] = [
                'tipo_entidad' => $tipo->value,
                'tipo_entidad_label' => $tipo->label(),
                'entidad_id' => (int) $fila['entidad_id'],
                'sucursal' => [
                    'id' => (int) $fila['sucursal_id'],
                    'codigo' => (string) ($fila['sucursal_codigo'] ?? ''),
                    'nombre' => (string) ($fila['sucursal_nombre'] ?? ''),
                ],
                'paciente' => [
                    'id' => (int) $fila['paciente_id'],
                    'codigo' => $fila['paciente_codigo'],
                    'nombre_completo' => (string) $fila['paciente_nombre'],
                    'estado' => (string) $fila['paciente_estado'],
                ],
                'tutor' => [
                    'id' => (int) $fila['tutor_id'],
                    'nombre_completo' => (string) $fila['tutor_nombre'],
                ],
                'area' => [
                    'id' => $fila['area_id'],
                    'nombre' => $fila['area_nombre'],
                ],
                'servicio' => [
                    'id' => (int) $fila['servicio_id'],
                    'nombre' => (string) $fila['servicio_nombre'],
                ],
                'sala' => $fila['sala_id'] === null
                    ? null
                    : [
                        'id' => (int) $fila['sala_id'],
                        'nombre' => (string) ($fila['sala_nombre'] ?? ''),
                    ],
                'profesional' => $fila['profesional_id'] === null
                    ? null
                    : [
                        'id' => (int) $fila['profesional_id'],
                        'nombre_completo' => (string) ($fila['profesional_nombre'] ?? ''),
                    ],
                'cantidad_sesiones' => $fila['cantidad_sesiones'],
                'fecha_inicio' => (string) $fila['fecha_inicio'],
                'fecha_fin' => (string) $fila['fecha_fin'],
                'dias' => $dias,
                'monto_esperado' => (string) $fila['monto_esperado'],
                'estado' => $estado,
                'estado_label' => $this->estadoLabel($estado, (bool) $fila['renovada']),
                'renovada' => (bool) $fila['renovada'],
                'retirada' => (bool) $fila['retirada'],
                'en_pausa' => (bool) $fila['en_pausa'],
                'can' => [
                    'view' => $puedeVer,
                    'renew' => $puedeRenovar,
                ],
            ];
        }

        return $resultado;
    }

    /**
     * @param  list<array<string, mixed>>  $filas
     * @param  array<string, mixed>  $filtros
     * @return list<array<string, mixed>>
     */
    private function aplicarFiltros(array $filas, array $filtros): array
    {
        $estado = (string) ($filtros['estado'] ?? 'todos');
        $renovacion = (string) ($filtros['renovacion'] ?? 'todas');

        return array_values(array_filter($filas, static function (array $fila) use ($estado, $renovacion): bool {
            if ($estado === 'vencidos' && $fila['estado'] !== 'vencida') {
                return false;
            }

            if ($estado === 'por_vencer' && $fila['estado'] !== 'por_vencer') {
                return false;
            }

            if ($renovacion === 'renovadas' && ! $fila['renovada']) {
                return false;
            }

            if ($renovacion === 'no_renovadas' && $fila['renovada']) {
                return false;
            }

            return true;
        }));
    }

    /**
     * @param  list<array<string, mixed>>  $filas
     * @return array<string, int>
     */
    private function resumen(array $filas): array
    {
        $vencidas = 0;
        $renovadas = 0;
        $noRenovadas = 0;
        $porVencer = 0;

        foreach ($filas as $fila) {
            if ($fila['estado'] === 'por_vencer') {
                $porVencer++;

                continue;
            }

            $vencidas++;

            if ($fila['renovada']) {
                $renovadas++;
            } else {
                $noRenovadas++;
            }
        }

        return [
            'total' => $vencidas + $porVencer,
            'vencidas' => $vencidas,
            'vencidas_renovadas' => $renovadas,
            'vencidas_no_renovadas' => $noRenovadas,
            'por_vencer' => $porVencer,
        ];
    }

    /**
     * @param  array<string, mixed>  $a
     * @param  array<string, mixed>  $b
     */
    public function ordenar(array $a, array $b): int
    {
        $comparacion = strcmp((string) $a['fecha_fin'], (string) $b['fecha_fin']);

        if ($comparacion !== 0) {
            return $comparacion;
        }

        return strcmp(
            (string) $a['paciente']['nombre_completo'],
            (string) $b['paciente']['nombre_completo'],
        );
    }

    private function estadoLabel(string $estado, bool $renovada): string
    {
        if ($estado === 'por_vencer') {
            return 'Por vencer';
        }

        return $renovada ? 'Vencida renovada' : 'Vencida no renovada';
    }
}
