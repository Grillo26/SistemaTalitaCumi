<?php

namespace App\Modules\Pagos\Support\Comprobantes;

use App\Modules\Pagos\Contracts\Comprobantes\ComprobanteRendererContract;
use App\Modules\Pagos\Contracts\Comprobantes\ComprobanteViewModel;
use App\Modules\Pagos\Enums\PapelComprobante;
use App\Modules\Pagos\Exceptions\Comprobantes\ComprobanteRendererException;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Renderer PDF real con dompdf (08.02/RF-004, RNF-008).
 */
final class DompdfComprobanteRenderer implements ComprobanteRendererContract
{
    public function disponible(): bool
    {
        return class_exists(Dompdf::class);
    }

    public function render(ComprobanteViewModel $viewModel): string
    {
        if (! $this->disponible()) {
            throw new ComprobanteRendererException(new \LogicException('dompdf no está instalado.'));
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
            $html = view('modules.pagos.comprobante', ['vm' => $viewModel])->render();
            $dompdf->loadHtml($html, 'UTF-8');
            $dompdf->setPaper($this->paper($viewModel->papel), 'portrait');
            $dompdf->render();

            return (string) $dompdf->output();
        } catch (Throwable $exception) {
            throw new ComprobanteRendererException($exception);
        }
    }

    /**
     * @return string|array{0: float, 1: float, 2: float, 3: float}
     */
    private function paper(PapelComprobante $papel): string|array
    {
        return match ($papel) {
            PapelComprobante::A5 => 'a5',
            PapelComprobante::A4 => 'a4',
            PapelComprobante::TERMICO => [
                0,
                0,
                226.77,
                (float) config('pagos.comprobante.papel_termico_alto_mm', 200) * 72 / 25.4,
            ],
        };
    }
}
