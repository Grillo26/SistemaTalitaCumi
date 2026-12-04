<?php

namespace App\Modules\Inventario\Support;

use App\Modules\Inventario\Contracts\MaterialReporteRendererContract;
use App\Modules\Inventario\Contracts\MaterialReporteViewModel;
use App\Modules\Inventario\Exceptions\MaterialPdfNoDisponibleException;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Renderer PDF del catálogo de materiales con dompdf (10.2/RF-011).
 */
final class DompdfMaterialReporteRenderer implements MaterialReporteRendererContract
{
    public function disponible(): bool
    {
        return class_exists(Dompdf::class);
    }

    public function render(MaterialReporteViewModel $viewModel): string
    {
        if (! $this->disponible()) {
            throw new MaterialPdfNoDisponibleException;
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
            $html = view('modules.inventario.materiales', ['vm' => $viewModel])->render();
            $dompdf->loadHtml($html, 'UTF-8');
            $dompdf->setPaper(
                (string) config('inventario.pdf.papel', 'a4'),
                $viewModel->orientacion === 'landscape' ? 'landscape' : 'portrait',
            );
            $dompdf->render();

            return (string) $dompdf->output();
        } catch (Throwable $exception) {
            throw new MaterialPdfNoDisponibleException($exception);
        }
    }
}
