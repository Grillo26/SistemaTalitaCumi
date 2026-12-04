<?php

namespace App\Modules\Pagos\Contracts\Ingresos;

use App\Modules\Pagos\Enums\EstadoPago;
use App\Modules\Pagos\Enums\TipoEntidadPago;
use App\Modules\Pagos\Models\MedioPago;
use App\Modules\Pagos\Models\Pago;
use App\Modules\Pagos\Models\PagoAnulacion;
use App\Modules\Pagos\Support\PagoPresenter;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/**
 * Implementación de lectura para 9.1.
 *
 * Las anulaciones se imputan por `anulado_en` (fecha del evento), igual que
 * caja y que `AnulacionesReporteContract`. Los pagos brutos se imputan por
 * `fecha_pago`.
 */
final class EloquentIngresosReporte implements IngresosReporteContract
{
    private const CONCEPTO_SQL = <<<'SQL'
CASE
    WHEN pago.inscripcion_sala_id IS NOT NULL THEN 'inscripcion_sala'
    WHEN pago.paquete_sesiones_id IS NOT NULL THEN 'paquete_sesiones'
    WHEN pago.atencion_entrevista_id IS NOT NULL THEN 'atencion_entrevista'
    WHEN pago.atencion_diagnostico_id IS NOT NULL THEN 'atencion_diagnostico'
    WHEN pago.venta_material_id IS NOT NULL THEN 'venta_material'
    ELSE 'otro'
END
SQL;

    public function pagosAgrupados(array $sucursalIds, string $desde, string $hasta): array
    {
        if ($sucursalIds === []) {
            return [];
        }

        $concepto = self::CONCEPTO_SQL;

        return Pago::query()
            ->whereIn('pago.sucursal_id', $sucursalIds)
            ->whereDate('pago.fecha_pago', '>=', $desde)
            ->whereDate('pago.fecha_pago', '<=', $hasta)
            ->selectRaw('pago.sucursal_id as sucursal_id')
            ->selectRaw('pago.fecha_pago as fecha')
            ->selectRaw("{$concepto} as concepto")
            ->selectRaw('pago.medio_pago as medio_pago')
            ->selectRaw('COUNT(*) as cantidad')
            ->selectRaw('COALESCE(SUM(pago.monto), 0) as monto')
            ->groupByRaw("pago.sucursal_id, pago.fecha_pago, {$concepto}, pago.medio_pago")
            ->orderBy('pago.fecha_pago')
            ->orderBy('pago.medio_pago')
            ->get()
            ->map(static fn ($fila): array => [
                'sucursal_id' => (int) $fila->sucursal_id,
                'fecha' => (string) $fila->fecha,
                'concepto' => (string) $fila->concepto,
                'medio_pago' => (string) $fila->medio_pago,
                'cantidad' => (int) $fila->cantidad,
                'monto' => bcadd((string) $fila->monto, '0', 2),
            ])
            ->values()
            ->all();
    }

    public function anulacionesAgrupadas(
        array $sucursalIds,
        string $desde,
        string $hasta,
        string $zona,
    ): array {
        if ($sucursalIds === []) {
            return [];
        }

        $inicio = CarbonImmutable::parse($desde, $zona)->startOfDay()->utc();
        $fin = CarbonImmutable::parse($hasta, $zona)->addDay()->startOfDay()->utc();
        $concepto = self::CONCEPTO_SQL;

        $agrupadas = [];

        $anulaciones = PagoAnulacion::query()
            ->join('pago', 'pago.id', '=', 'pago_anulacion.pago_id')
            ->whereIn('pago_anulacion.sucursal_id', $sucursalIds)
            ->where('pago_anulacion.anulado_en', '>=', $inicio)
            ->where('pago_anulacion.anulado_en', '<', $fin)
            ->get([
                'pago_anulacion.sucursal_id',
                'pago_anulacion.anulado_en',
                'pago_anulacion.motivo_codigo_snapshot',
                'pago_anulacion.motivo_nombre_snapshot',
                'pago.medio_pago',
                'pago.monto',
                'pago.inscripcion_sala_id',
                'pago.paquete_sesiones_id',
                'pago.atencion_entrevista_id',
                'pago.atencion_diagnostico_id',
                'pago.venta_material_id',
            ]);

        foreach ($anulaciones as $anulacion) {
            $this->acumularAnulacion(
                $agrupadas,
                (int) $anulacion->sucursal_id,
                $anulacion->anulado_en->setTimezone($zona)->toDateString(),
                $this->conceptoDePago($anulacion),
                (string) $anulacion->medio_pago,
                (string) $anulacion->motivo_codigo_snapshot,
                (string) $anulacion->motivo_nombre_snapshot,
                (int) 1,
                (string) $anulacion->monto,
            );
        }

        // Compatibilidad con anulaciones anteriores a 08.04, sin fila en
        // `pago_anulacion`. Se imputan por `pago.anulado_en`.
        $legacy = Pago::query()
            ->leftJoin('pago_anulacion', 'pago_anulacion.pago_id', '=', 'pago.id')
            ->whereIn('pago.sucursal_id', $sucursalIds)
            ->where('pago.estado', EstadoPago::ANULADO->value)
            ->whereNull('pago_anulacion.id')
            ->where('pago.anulado_en', '>=', $inicio)
            ->where('pago.anulado_en', '<', $fin)
            ->get([
                'pago.sucursal_id',
                'pago.anulado_en',
                'pago.medio_pago',
                'pago.monto',
                'pago.inscripcion_sala_id',
                'pago.paquete_sesiones_id',
                'pago.atencion_entrevista_id',
                'pago.atencion_diagnostico_id',
                'pago.venta_material_id',
            ]);

        foreach ($legacy as $pago) {
            $this->acumularAnulacion(
                $agrupadas,
                (int) $pago->sucursal_id,
                $pago->anulado_en->setTimezone($zona)->toDateString(),
                $this->conceptoDePago($pago),
                (string) $pago->medio_pago,
                'sin_registro',
                'Sin registro',
                1,
                (string) $pago->monto,
            );
        }

        usort($agrupadas, static fn (array $a, array $b): int => [
            $a['fecha'],
            $a['sucursal_id'],
            $a['concepto'],
            $a['medio_pago'],
            $a['motivo_codigo'],
        ] <=> [
            $b['fecha'],
            $b['sucursal_id'],
            $b['concepto'],
            $b['medio_pago'],
            $b['motivo_codigo'],
        ]);

        return array_values($agrupadas);
    }

    public function pagadoPorEntidad(array $entidades, string $hasta): array
    {
        $inscripciones = [];
        $paquetes = [];

        foreach ($entidades as $entidad) {
            $tipo = (string) ($entidad['tipo'] ?? '');
            $id = (int) ($entidad['id'] ?? 0);

            if ($id <= 0) {
                continue;
            }

            if ($tipo === TipoEntidadPago::INSCRIPCION_SALA->value) {
                $inscripciones[] = $id;
            } elseif ($tipo === TipoEntidadPago::PAQUETE_SESIONES->value) {
                $paquetes[] = $id;
            }
        }

        $resultado = [];

        foreach ($this->sumarPagosPorColumna('inscripcion_sala_id', $inscripciones, $hasta) as $id => $monto) {
            $resultado[TipoEntidadPago::INSCRIPCION_SALA->value.':'.$id] = $monto;
        }

        foreach ($this->sumarPagosPorColumna('paquete_sesiones_id', $paquetes, $hasta) as $id => $monto) {
            $resultado[TipoEntidadPago::PAQUETE_SESIONES->value.':'.$id] = $monto;
        }

        return $resultado;
    }

    public function detallePagos(
        array $sucursalIds,
        array $filtros,
        int $page,
        int $perPage,
    ): LengthAwarePaginator {
        $perPage = max(1, min($perPage, 50));

        $query = Pago::query()
            ->whereIn('pago.sucursal_id', $sucursalIds)
            ->whereDate('pago.fecha_pago', '>=', (string) ($filtros['desde'] ?? '0001-01-01'))
            ->whereDate('pago.fecha_pago', '<=', (string) ($filtros['hasta'] ?? '9999-12-31'));

        $concepto = (string) ($filtros['concepto'] ?? '');

        if ($concepto !== '') {
            if ($concepto === 'otro') {
                $query->whereNull('pago.inscripcion_sala_id')
                    ->whereNull('pago.paquete_sesiones_id')
                    ->whereNull('pago.atencion_entrevista_id')
                    ->whereNull('pago.atencion_diagnostico_id')
                    ->whereNull('pago.venta_material_id');
            } else {
                $columna = match ($concepto) {
                    TipoEntidadPago::INSCRIPCION_SALA->value => 'inscripcion_sala_id',
                    TipoEntidadPago::PAQUETE_SESIONES->value => 'paquete_sesiones_id',
                    TipoEntidadPago::ATENCION_ENTREVISTA->value => 'atencion_entrevista_id',
                    TipoEntidadPago::ATENCION_DIAGNOSTICO->value => 'atencion_diagnostico_id',
                    TipoEntidadPago::VENTA_MATERIAL->value => 'venta_material_id',
                    default => null,
                };

                if ($columna !== null) {
                    $query->whereNotNull('pago.'.$columna);
                }
            }
        }

        $medio = (string) ($filtros['medio_pago'] ?? '');

        if ($medio !== '') {
            $query->where('pago.medio_pago', $medio);
        }

        $estado = (string) ($filtros['estado'] ?? '');

        if (in_array($estado, [EstadoPago::VIGENTE->value, EstadoPago::ANULADO->value], true)) {
            $query->where('pago.estado', $estado);
        }

        $paginador = $query
            ->orderByDesc('pago.fecha_pago')
            ->orderByDesc('pago.id')
            ->paginate($perPage, ['pago.*'], 'page', max(1, $page));

        return $paginador->through(function (Pago $pago): array {
            $fila = PagoPresenter::fila($pago);
            $tipo = $fila['entidad']['tipo'] ?? null;

            $fila['concepto'] = $tipo ?? 'otro';
            $fila['concepto_label'] = $tipo === null
                ? 'Otro'
                : (TipoEntidadPago::tryFrom($tipo)?->label() ?? 'Otro');

            return $fila;
        });
    }

    public function medios(): array
    {
        return MedioPago::query()
            ->orderBy('orden')
            ->orderBy('id')
            ->get(['codigo', 'nombre', 'orden'])
            ->map(static fn (MedioPago $medio): array => [
                'codigo' => (string) $medio->codigo,
                'nombre' => (string) $medio->nombre,
                'orden' => (int) $medio->orden,
            ])
            ->values()
            ->all();
    }

    /**
     * @param  list<int>  $ids
     * @return array<int, string>
     */
    private function sumarPagosPorColumna(string $columna, array $ids, string $hasta): array
    {
        $ids = array_values(array_unique($ids));

        if ($ids === []) {
            return [];
        }

        $filas = Pago::query()
            ->whereIn('pago.'.$columna, $ids)
            ->where('pago.estado', EstadoPago::VIGENTE->value)
            ->whereDate('pago.fecha_pago', '<=', $hasta)
            ->selectRaw('pago.'.$columna.' as entidad_id')
            ->selectRaw('COALESCE(SUM(pago.monto), 0) as pagado')
            ->groupBy('pago.'.$columna)
            ->get();

        $resultado = [];

        foreach ($filas as $fila) {
            $resultado[(int) $fila->entidad_id] = bcadd((string) $fila->pagado, '0', 2);
        }

        return $resultado;
    }

    /**
     * @param  array<string, array<string, mixed>>  $agrupadas
     */
    private function acumularAnulacion(
        array &$agrupadas,
        int $sucursalId,
        string $fecha,
        string $concepto,
        string $medio,
        string $motivoCodigo,
        string $motivoNombre,
        int $cantidad,
        string $monto,
    ): void {
        $clave = implode('|', [$sucursalId, $fecha, $concepto, $medio, $motivoCodigo]);

        if (! isset($agrupadas[$clave])) {
            $agrupadas[$clave] = [
                'sucursal_id' => $sucursalId,
                'fecha' => $fecha,
                'concepto' => $concepto,
                'medio_pago' => $medio,
                'motivo_codigo' => $motivoCodigo,
                'motivo_nombre' => $motivoNombre,
                'cantidad' => 0,
                'monto' => '0.00',
            ];
        }

        $agrupadas[$clave]['cantidad'] += $cantidad;
        $agrupadas[$clave]['monto'] = bcadd($agrupadas[$clave]['monto'], $monto, 2);
    }

    private function conceptoDePago(object $pago): string
    {
        return match (true) {
            $pago->inscripcion_sala_id !== null => TipoEntidadPago::INSCRIPCION_SALA->value,
            $pago->paquete_sesiones_id !== null => TipoEntidadPago::PAQUETE_SESIONES->value,
            $pago->atencion_entrevista_id !== null => TipoEntidadPago::ATENCION_ENTREVISTA->value,
            $pago->atencion_diagnostico_id !== null => TipoEntidadPago::ATENCION_DIAGNOSTICO->value,
            ($pago->venta_material_id ?? null) !== null => TipoEntidadPago::VENTA_MATERIAL->value,
            default => 'otro',
        };
    }
}
