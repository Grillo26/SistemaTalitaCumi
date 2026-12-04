<?php

namespace App\Modules\Inventario\Support;

use App\Modules\Inventario\Contracts\InventarioReporteRendererContract;
use App\Modules\Inventario\Contracts\InventarioReporteViewModel;
use App\Modules\Inventario\Exceptions\InventarioPdfNoDisponibleException;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Renderer PDF del inventario general con dompdf (10.1/RF-010).
 */
final class DompdfInventarioReporteRenderer implements InventarioReporteRendererContract
{
    public function disponible(): bool
    {
        return class_exists(Dompdf::class);
    }

    public function render(InventarioReporteViewModel $viewModel): string
    {
        if (! $this->disponible()) {
            throw new InventarioPdfNoDisponibleException;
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
            $html = view('modules.inventario.reporte', ['vm' => $viewModel])->render();
            $dompdf->loadHtml($html, 'UTF-8');
            $dompdf->setPaper(
                (string) config('inventario.pdf.papel', 'a4'),
                $viewModel->orientacion === 'landscape' ? 'landscape' : 'portrait',
            );
            $dompdf->render();

            return (string) $dompdf->output();
        } catch (Throwable $exception) {
            throw new InventarioPdfNoDisponibleException($exception);
        }
    }
}
