<?php

namespace App\Modules\Inventario\Support;

use App\Modules\Inventario\Contracts\VentaReporteRendererContract;
use App\Modules\Inventario\Contracts\VentaReporteViewModel;
use App\Modules\Inventario\Exceptions\VentaPdfNoDisponibleException;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Renderer PDF del reporte de ventas con dompdf (10.3/RF-015).
 */
final class DompdfVentaReporteRenderer implements VentaReporteRendererContract
{
    public function disponible(): bool
    {
        return class_exists(Dompdf::class);
    }

    public function render(VentaReporteViewModel $viewModel): string
    {
        if (! $this->disponible()) {
            throw new VentaPdfNoDisponibleException;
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
            $html = view('modules.inventario.ventas', ['vm' => $viewModel])->render();
            $dompdf->loadHtml($html, 'UTF-8');
            $dompdf->setPaper(
                (string) config('inventario.pdf.papel', 'a4'),
                $viewModel->orientacion === 'portrait' ? 'portrait' : 'landscape',
            );
            $dompdf->render();

            return (string) $dompdf->output();
        } catch (Throwable $exception) {
            throw new VentaPdfNoDisponibleException($exception);
        }
    }
}
