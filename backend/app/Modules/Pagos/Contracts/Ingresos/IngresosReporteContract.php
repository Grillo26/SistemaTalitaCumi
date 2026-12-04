<?php

namespace App\Modules\Pagos\Contracts\Ingresos;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/**
 * Contrato de lectura para 9.1 — Reportes de ingresos
 * (docs/09_REPORTES_ALERTAS/1_ingresos_diarios_semanales.md).
 *
 * Solo lectura. No modifica pagos ni escribe en tablas de otros módulos.
 * Los montos viajan como string decimal con dos posiciones.
 */
interface IngresosReporteContract
{
    /**
     * Pagos agrupados por sucursal, fecha, concepto y medio.
     *
     * Incluye pagos vigentes y anulados porque las anulaciones se descuentan
     * por separado, por fecha de anulación (RN-003).
     *
     * @param  list<int>  $sucursalIds
     * @return list<array{
     *     sucursal_id:int,
     *     fecha:string,
     *     concepto:string,
     *     medio_pago:string,
     *     cantidad:int,
     *     monto:string
     * }>
     */
    public function pagosAgrupados(array $sucursalIds, string $desde, string $hasta): array;

    /**
     * Anulaciones agrupadas por sucursal, fecha local de anulación, concepto,
     * medio y motivo.
     *
     * @param  list<int>  $sucursalIds
     * @return list<array{
     *     sucursal_id:int,
     *     fecha:string,
     *     concepto:string,
     *     medio_pago:string,
     *     motivo_codigo:string,
     *     motivo_nombre:string,
     *     cantidad:int,
     *     monto:string
     * }>
     */
    public function anulacionesAgrupadas(
        array $sucursalIds,
        string $desde,
        string $hasta,
        string $zona,
    ): array;

    /**
     * Total pagado vigente por entidad, con pagos hasta la fecha indicada.
     *
     * @param  list<array{tipo:string, id:int}>  $entidades
     * @return array<string, string> clave "tipo:id" => total pagado
     */
    public function pagadoPorEntidad(array $entidades, string $hasta): array;

    /**
     * Detalle paginado de pagos del período, con filtros de concepto, medio y
     * estado.
     *
     * @param  list<int>  $sucursalIds
     * @param  array<string, mixed>  $filtros
     */
    public function detallePagos(
        array $sucursalIds,
        array $filtros,
        int $page,
        int $perPage,
    ): LengthAwarePaginator;

    /**
     * Catálogo de medios de pago para presentar columnas estables.
     *
     * @return list<array{codigo:string, nombre:string, orden:int}>
     */
    public function medios(): array;
}
