<?php

namespace App\Modules\Reportes\Support\Ingresos;

use App\Modules\Reportes\Contracts\Ingresos\IngresoReporteRendererContract;
use App\Modules\Reportes\Contracts\Ingresos\IngresoReporteViewModel;
use App\Modules\Reportes\Exceptions\ReportePdfNoDisponibleException;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Renderer PDF real del reporte de ingresos con dompdf (09.1/RF-008).
 * Genera el PDF en memoria y no lo guarda en disco.
 */
final class DompdfIngresoReporteRenderer implements IngresoReporteRendererContract
{
    public function disponible(): bool
    {
        return class_exists(Dompdf::class);
    }

    public function render(IngresoReporteViewModel $viewModel): string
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
            $html = view('modules.reportes.ingresos', ['vm' => $viewModel])->render();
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
