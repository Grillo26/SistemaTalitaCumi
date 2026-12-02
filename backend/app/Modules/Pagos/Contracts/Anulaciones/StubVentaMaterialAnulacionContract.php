<?php

namespace App\Modules\Pagos\Contracts\Anulaciones;

use LogicException;

/**
 * Stub de 10.3 — Venta de materiales. Nunca simula stock ni devoluciones.
 */
final class StubVentaMaterialAnulacionContract implements VentaMaterialAnulacionContract
{
    public function disponible(): bool
    {
        return false;
    }

    public function registrarDevolucionPorAnulacion(
        int $ventaMaterialId,
        int $pagoId,
        string $motivoCodigo,
        ?string $observaciones,
        int $usuarioId,
    ): void {
        throw new LogicException('Módulo 10.3 — Venta de materiales no implementado todavía.');
    }
}
