<?php

namespace App\Modules\Pagos\Contracts\Comprobantes;

/**
 * Renderer PDF aislado de la librería (08.02/RF-004).
 *
 * Si no hay librería autorizada, `UnavailableComprobanteRenderer` responde
 * `disponible() = false` y lanza LogicException.
 */
interface ComprobanteRendererContract
{
    public function disponible(): bool;

    /**
     * @return string bytes del PDF
     */
    public function render(ComprobanteViewModel $viewModel): string;
}
