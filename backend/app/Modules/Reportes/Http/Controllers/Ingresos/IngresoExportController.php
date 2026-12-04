<?php

namespace App\Modules\Reportes\Http\Controllers\Ingresos;

use App\Models\User;
use App\Modules\Reportes\Contracts\Ingresos\IngresoReporteRendererContract;
use App\Modules\Reportes\Contracts\Ingresos\IngresoReporteViewModel;
use App\Modules\Reportes\Exceptions\ReporteExportacionMuyGrandeException;
use App\Modules\Reportes\Http\Requests\Ingresos\ExportarIngresoRequest;
use App\Modules\Reportes\Queries\Ingresos\GetIngresoReporteQuery;
use App\Modules\Reportes\Support\Ingresos\IngresoAuditContext;
use App\Modules\Reportes\Support\Ingresos\IngresoCsvExporter;
use App\Modules\Seguridad\Contracts\AuditRecorderContract;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * [09.1/RF-008, RF-009, RF-012, RNF-012] Exportación PDF/Excel del reporte.
 *
 * La exportación respeta exactamente los filtros del reporte y se audita antes
 * de generar el archivo.
 */
final class IngresoExportController
{
    public function export(
        ExportarIngresoRequest $request,
        GetIngresoReporteQuery $query,
        IngresoCsvExporter $csv,
        IngresoReporteRendererContract $pdf,
        AuditRecorderContract $audit,
    ): Response|StreamedResponse {
        /** @var User $actor */
        $actor = $request->user();
        $data = $request->validated();
        $formato = (string) ($data['formato'] ?? 'excel');

        $payload = $query($data, $actor);
        $cantidadExportacion = $formato === 'pdf'
            ? (int) ($payload['resumen']['pagos_cantidad'] ?? 0)
            : $csv->count($payload);

        $maximo = (int) config('reportes.export_max_rows', 10000);

        if ($formato !== 'pdf' && $cantidadExportacion > $maximo) {
            throw new ReporteExportacionMuyGrandeException;
        }

        $filtros = IngresoAuditContext::filtros($data, $payload) + ['formato' => $formato];

        $audit->registrarExportacion(
            recurso: 'reportes_ingresos',
            filtros: $filtros,
            cantidad: $cantidadExportacion,
            sucursalId: IngresoAuditContext::sucursalId($payload),
            usuarioId: $actor->id,
            ip: $request->ip(),
        );

        $periodo = $payload['periodo'];
        $base = 'reporte_ingresos_'.$periodo['tipo'].'_'.$periodo['desde'].'_'.$periodo['hasta'];

        if ($formato === 'pdf') {
            $viewModel = new IngresoReporteViewModel(
                contenido: $payload,
                titulo: $this->titulo($periodo['tipo']),
                generadoEn: (string) ($payload['generado_en'] ?? now()->toIso8601String()),
                usuario: (string) $actor->name,
                orientacion: $periodo['tipo'] === 'diario' ? 'portrait' : 'landscape',
            );

            return response($pdf->render($viewModel), 200, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'attachment; filename="'.$base.'.pdf"',
                'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
                'Pragma' => 'no-cache',
                'X-Content-Type-Options' => 'nosniff',
            ]);
        }

        return response()->streamDownload(function () use ($payload, $csv): void {
            $handle = fopen('php://output', 'w');

            if ($handle === false) {
                return;
            }

            $csv->write($payload, $handle);
            fclose($handle);
        }, $base.'.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    private function titulo(string $tipo): string
    {
        return match ($tipo) {
            'semanal' => 'Reporte de ingresos semanales',
            'rango' => 'Reporte de ingresos por rango',
            default => 'Reporte de ingresos diarios',
        };
    }
}
