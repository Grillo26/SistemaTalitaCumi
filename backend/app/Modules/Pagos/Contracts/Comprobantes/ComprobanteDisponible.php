<?php

namespace App\Modules\Pagos\Contracts\Comprobantes;

use App\Modules\Pagos\Contracts\ComprobantePagoContract;

/**
 * Implementación real de la costura de 08.01: el comprobante está disponible
 * solo si el renderer PDF está instalado y operativo.
 */
final class ComprobanteDisponible implements ComprobantePagoContract
{
    public function __construct(private readonly ComprobanteRendererContract $renderer) {}

    public function disponible(): bool
    {
        return $this->renderer->disponible();
    }
}
