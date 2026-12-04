<?php

namespace App\Modules\Pagos\Contracts\Analitica;

/**
 * Agregados de ingresos para 9.4 — reportes por servicio, profesional y
 * sucursal.
 *
 * Mantiene el mismo criterio de 9.1: los pagos brutos se imputan por
 * `fecha_pago` y las anulaciones por `anulado_en` local. Los montos viajan
 * como string decimal de dos posiciones.
 */
interface AnaliticaIngresosContract
{
    /**
     * @param  list<int>  $sucursalIds
     * @param  array<string, mixed>  $filtros
     * @return list<array{
     *     sucursal_id:int,
     *     clave:int,
     *     bruto:string,
     *     anulado:string,
     *     neto:string,
     *     cantidad:int,
     *     cantidad_anulaciones:int
     * }>
     */
    public function ingresosPorDimension(
        array $sucursalIds,
        string $desde,
        string $hasta,
        string $zona,
        string $dimension,
        array $filtros = [],
    ): array;
}
