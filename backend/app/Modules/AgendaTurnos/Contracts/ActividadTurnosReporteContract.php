<?php

namespace App\Modules\AgendaTurnos\Contracts;

/**
 * Agregados de actividad de turnos para 9.4.
 *
 * No aplica permisos ni etiquetas: Reportes resuelve el alcance y los
 * nombres. Solo devuelve claves y conteos operativos.
 */
interface ActividadTurnosReporteContract
{
    /**
     * @param  list<int>  $sucursalIds
     * @param  array<string, mixed>  $filtros
     * @return list<array{
     *     sucursal_id:int,
     *     clave:int,
     *     programados:int,
     *     atendidos:int,
     *     faltados:int,
     *     cancelados:int,
     *     pendientes:int,
     *     reprogramados:int,
     *     porcentaje:float
     * }>
     */
    public function agregar(
        array $sucursalIds,
        string $desde,
        string $hasta,
        string $dimension,
        array $filtros = [],
    ): array;
}
