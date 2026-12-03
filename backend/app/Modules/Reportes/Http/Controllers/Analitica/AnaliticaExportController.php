<?php

namespace App\Modules\Reportes\Http\Controllers\Analitica;

use App\Models\User;
use App\Modules\Reportes\Contracts\Analitica\AnaliticaReporteRendererContract;
use App\Modules\Reportes\Contracts\Analitica\AnaliticaReporteViewModel;
use App\Modules\Reportes\Exceptions\ReporteExportacionMuyGrandeException;
use App\Modules\Reportes\Http\Requests\Analitica\ExportarAnaliticaRequest;
use App\Modules\Reportes\Queries\Analitica\GetAnaliticaReporteQuery;
use App\Modules\Reportes\Support\Analitica\AnaliticaCsvExporter;
use App\Modules\Seguridad\Contracts\AuditRecorderContract;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * [09.4/RF-008, RF-009, RNF-012] Exportación PDF/Excel del reporte analítico.
 */
final class AnaliticaExportController
{
    public function export(
        ExportarAnaliticaRequest $request,
        GetAnaliticaReporteQuery $query,
        AnaliticaCsvExporter $csv,
        AnaliticaReporteRendererContract $pdf,
        AuditRecorderContract $audit,
    ): Response|StreamedResponse {
        /** @var User $actor */
        $actor = $request->user();
        $data = $request->validated();
        $formato = (string) ($data['formato'] ?? 'excel');

        $payload = $query($data, $actor);
        $cantidad = count($payload['filas'] ?? []);
        $maximo = (int) config('reportes.analitica.export_max_rows', 10000);

        if ($formato !== 'pdf' && $cantidad > $maximo) {
            throw new ReporteExportacionMuyGrandeException;
        }

        $audit->registrarExportacion(
            recurso: 'reportes_analitica',
            filtros: array_filter([
                'agrupacion' => $data['agrupacion'] ?? null,
                'sucursal_id' => $data['sucursal_id'] ?? null,
                'servicio_id' => $data['servicio_id'] ?? null,
                'profesional_id' => $data['profesional_id'] ?? null,
                'periodo_desde' => $data['periodo_desde'] ?? null,
                'periodo_hasta' => $data['periodo_hasta'] ?? null,
                'comparar' => $data['comparar'] ?? null,
                'comparar_desde' => $data['comparar_desde'] ?? null,
                'comparar_hasta' => $data['comparar_hasta'] ?? null,
                'formato' => $formato,
            ], static fn (mixed $valor): bool => $valor !== null && $valor !== ''),
            cantidad: $cantidad,
            sucursalId: isset($data['sucursal_id']) ? (int) $data['sucursal_id'] : null,
            usuarioId: $actor->id,
            ip: $request->ip(),
        );

        $base = 'reporte_analitica_'.($data['agrupacion'] ?? 'servicio').'_'.now()->format('Ymd');

        if ($formato === 'pdf') {
            $viewModel = new AnaliticaReporteViewModel(
                contenido: $payload,
                titulo: 'Reporte por servicio, profesional y sucursal',
                generadoEn: now()->toIso8601String(),
                usuario: (string) $actor->name,
                orientacion: 'landscape',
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
}
