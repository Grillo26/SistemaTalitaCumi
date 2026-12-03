<?php

namespace App\Modules\Pagos\Contracts\Caja;

/**
 * Renderer PDF del acta de caja (08.03/RF-009).
 *
 * Si no hay librería autorizada, `UnavailableActaCajaRenderer` responde
 * `disponible() = false` y lanza LogicException; el resto del submódulo sigue
 * operativo.
 */
interface ActaCajaRendererContract
{
    public function disponible(): bool;

    /**
     * @return string bytes del PDF
     */
    public function render(ActaCajaViewModel $viewModel): string;
}
