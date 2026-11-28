<?php

namespace App\Modules\Pagos\Contracts\Comprobantes;

use App\Modules\Pagos\Exceptions\Comprobantes\ComprobantePdfUnavailableException;

final class UnavailableComprobanteRenderer implements ComprobanteRendererContract
{
    public function disponible(): bool
    {
        return false;
    }

    public function render(ComprobanteViewModel $viewModel): string
    {
        throw new ComprobantePdfUnavailableException;
    }
}
