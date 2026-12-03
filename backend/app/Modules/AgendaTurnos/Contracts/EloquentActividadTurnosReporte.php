<?php

namespace App\Modules\AgendaTurnos\Contracts;

use App\Modules\AgendaTurnos\Enums\EstadoTurno;
use App\Modules\AgendaTurnos\Models\Turno;
use App\Modules\AgendaTurnos\Rules\PorcentajeAsistenciaRule;

/**
 * Implementación de actividad de turnos para 9.4.
 *
 * `programados` es el total de turnos del período; los demás estados se
 * desglosan sin modificar los datos de Agenda.
 */
final class EloquentActividadTurnosReporte implements ActividadTurnosReporteContract
{
    public function __construct(private readonly PorcentajeAsistenciaRule $porcentaje) {}

    public function agregar(
        array $sucursalIds,
        string $desde,
        string $hasta,
        string $dimension,
        array $filtros = [],
    ): array {
        if ($sucursalIds === []) {
            return [];
        }

        $columna = match ($dimension) {
            'servicio' => 'servicio_id',
            'profesional' => 'profesional_id',
            default => 'sucursal_id',
        };

        $query = Turno::query()
            ->whereIn('sucursal_id', $sucursalIds)
            ->whereDate('fecha', '>=', $desde)
            ->whereDate('fecha', '<=', $hasta);

        if (! empty($filtros['servicio_id'])) {
            $query->where('servicio_id', (int) $filtros['servicio_id']);
        }

        if (! empty($filtros['profesional_id'])) {
            $query->where('profesional_id', (int) $filtros['profesional_id']);
        }

        $claveSql = $columna === 'profesional_id'
            ? 'COALESCE(profesional_id, 0)'
            : $columna;

        return $query
            ->selectRaw('sucursal_id as sucursal_id')
            ->selectRaw($claveSql.' as clave')
            ->selectRaw('COUNT(*) as programados')
            ->selectRaw("SUM(CASE WHEN estado = '".EstadoTurno::ASISTIO->value."' THEN 1 ELSE 0 END) as atendidos")
            ->selectRaw("SUM(CASE WHEN estado = '".EstadoTurno::FALTO->value."' THEN 1 ELSE 0 END) as faltados")
            ->selectRaw("SUM(CASE WHEN estado = '".EstadoTurno::CANCELADO->value."' THEN 1 ELSE 0 END) as cancelados")
            ->selectRaw("SUM(CASE WHEN estado = '".EstadoTurno::PROGRAMADO->value."' THEN 1 ELSE 0 END) as pendientes")
            ->selectRaw("SUM(CASE WHEN estado = '".EstadoTurno::REPROGRAMADO->value."' THEN 1 ELSE 0 END) as reprogramados")
            ->groupByRaw($claveSql === 'sucursal_id' ? 'sucursal_id' : 'sucursal_id, '.$claveSql)
            ->orderBy('sucursal_id')
            ->orderBy('clave')
            ->get()
            ->map(function (object $fila): array {
                $atendidos = (int) $fila->atendidos;
                $faltados = (int) $fila->faltados;

                return [
                    'sucursal_id' => (int) $fila->sucursal_id,
                    'clave' => (int) $fila->clave,
                    'programados' => (int) $fila->programados,
                    'atendidos' => $atendidos,
                    'faltados' => $faltados,
                    'cancelados' => (int) $fila->cancelados,
                    'pendientes' => (int) $fila->pendientes,
                    'reprogramados' => (int) $fila->reprogramados,
                    'porcentaje' => $this->porcentaje->calcular($atendidos, $faltados),
                ];
            })
            ->all();
    }
}
