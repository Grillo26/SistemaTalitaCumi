<?php

namespace App\Modules\Pagos\Contracts\Anulaciones;

/**
 * Conexión con 10.3 — Venta de materiales (08.04, docs/10_INVENTARIO_VENTAS
 * /03_venta_materiales_stock.md).
 *
 * Cuando 10.3 habilite `pago.venta_material_id`, la anulación del pago debe
 * reponer stock en la misma transacción. Hasta entonces el stub responde 503
 * y 08.01 mantiene bloqueada la venta de materiales.
 */
interface VentaMaterialAnulacionContract
{
    public function disponible(): bool;

    /**
     * Repone el stock de una venta anulada. Debe ejecutarse dentro de la
     * transacción de la anulación del pago.
     */
    public function registrarDevolucionPorAnulacion(
        int $ventaMaterialId,
        int $pagoId,
        string $motivoCodigo,
        ?string $observaciones,
        int $usuarioId,
    ): void;
}
