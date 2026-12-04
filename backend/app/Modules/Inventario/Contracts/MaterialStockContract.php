<?php

namespace App\Modules\Inventario\Contracts;

/**
 * Operaciones de stock del catálogo para 10.3 — Venta de materiales.
 *
 * Todas las escrituras son transaccionales y registran un movimiento
 * inmutable. 10.3 debe invocarlas dentro de su propia transacción.
 */
interface MaterialStockContract
{
    /**
     * Descuenta stock por una venta. `cantidad` debe ser positiva.
     */
    public function descontar(
        int $materialId,
        int $sucursalId,
        int $cantidad,
        int $usuarioId,
        string $referenciaTipo,
        int $referenciaId,
    ): void;

    /**
     * Repone stock por una anulación. `cantidad` debe ser positiva.
     */
    public function reponer(
        int $materialId,
        int $sucursalId,
        int $cantidad,
        int $usuarioId,
        string $referenciaTipo,
        int $referenciaId,
        ?string $motivo = null,
    ): void;

    /**
     * Ajusta el stock a un valor absoluto y registra el movimiento.
     */
    public function ajustar(
        int $materialId,
        int $sucursalId,
        int $stockNuevo,
        string $motivo,
        int $usuarioId,
        ?int $expectedVersion = null,
    ): MaterialStockResultado;
}
