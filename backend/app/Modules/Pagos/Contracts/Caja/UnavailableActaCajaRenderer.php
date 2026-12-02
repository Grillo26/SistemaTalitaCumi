<?php

namespace App\Modules\Pagos\Contracts\Caja;

use App\Modules\Pagos\Exceptions\Caja\CajaRendererException;
use LogicException;

/**
 * Renderer de acta no disponible (sin librería autorizada).
 */
final class UnavailableActaCajaRenderer implements ActaCajaRendererContract
{
    public function disponible(): bool
    {
        return false;
    }

    public function render(ActaCajaViewModel $viewModel): string
    {
        throw new CajaRendererException(new LogicException('No hay un renderizador de PDF autorizado para el acta de caja.'));
    }
}
