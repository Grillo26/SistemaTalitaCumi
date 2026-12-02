<?php

namespace App\Modules\Pagos\Support\Caja;

use App\Modules\Pagos\Contracts\Caja\ActaCajaRendererContract;
use App\Modules\Pagos\Contracts\Caja\ActaCajaViewModel;
use App\Modules\Pagos\Exceptions\Caja\CajaRendererException;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Renderer PDF real del acta con dompdf (08.03/RF-009). Reutiliza la librería
 * autorizada de 08.02; no guarda el PDF en disco.
 */
final class DompdfActaCajaRenderer implements ActaCajaRendererContract
{
    public function disponible(): bool
    {
        return class_exists(Dompdf::class);
    }

    public function render(ActaCajaViewModel $viewModel): string
    {
        if (! $this->disponible()) {
            throw new CajaRendererException(new \LogicException('dompdf no está instalado.'));
        }

        try {
            $options = new Options([
                'isRemoteEnabled' => false,
                'isHtml5ParserEnabled' => true,
                'defaultFont' => 'DejaVu Sans',
                'enable_font_subsetting' => true,
                'chroot' => Storage::disk('local')->path(''),
            ]);

            $dompdf = new Dompdf($options);
            $html = view('modules.pagos.acta-caja', ['vm' => $viewModel])->render();
            $dompdf->loadHtml($html, 'UTF-8');
            $dompdf->setPaper('a4', 'portrait');
            $dompdf->render();

            return (string) $dompdf->output();
        } catch (Throwable $exception) {
            throw new CajaRendererException($exception);
        }
    }
}
