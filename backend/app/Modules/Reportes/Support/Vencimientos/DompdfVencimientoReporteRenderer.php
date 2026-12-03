<?php

namespace App\Modules\Reportes\Support\Vencimientos;

use App\Modules\Reportes\Contracts\Vencimientos\VencimientoReporteRendererContract;
use App\Modules\Reportes\Contracts\Vencimientos\VencimientoReporteViewModel;
use App\Modules\Reportes\Exceptions\ReportePdfNoDisponibleException;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Renderer PDF del reporte de vencimientos con dompdf (09.3/RF-006).
 */
final class DompdfVencimientoReporteRenderer implements VencimientoReporteRendererContract
{
    public function disponible(): bool
    {
        return class_exists(Dompdf::class);
    }

    public function render(VencimientoReporteViewModel $viewModel): string
    {
        if (! $this->disponible()) {
            throw new ReportePdfNoDisponibleException;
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
            $html = view('modules.reportes.vencimientos', ['vm' => $viewModel])->render();
            $dompdf->loadHtml($html, 'UTF-8');
            $dompdf->setPaper(
                (string) config('reportes.pdf.papel', 'a4'),
                $viewModel->orientacion === 'landscape' ? 'landscape' : 'portrait',
            );
            $dompdf->render();

            return (string) $dompdf->output();
        } catch (Throwable $exception) {
            throw new ReportePdfNoDisponibleException($exception);
        }
    }
}
