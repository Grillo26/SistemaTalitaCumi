<?php

namespace App\Modules\Reportes\Http\Controllers\Alertas;

use App\Models\User;
use App\Modules\Reportes\Contracts\Alertas\AlertaReporteRendererContract;
use App\Modules\Reportes\Contracts\Alertas\AlertaReporteViewModel;
use App\Modules\Reportes\Exceptions\ReporteExportacionMuyGrandeException;
use App\Modules\Reportes\Http\Requests\Alertas\ExportarAlertaRequest;
use App\Modules\Reportes\Queries\Alertas\GetAlertasPanelQuery;
use App\Modules\Reportes\Support\Alertas\AlertaCsvExporter;
use App\Modules\Seguridad\Contracts\AuditRecorderContract;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * [09.2/RF-013, RNF-012] Exportación PDF/Excel del panel de alertas.
 */
final class AlertaExportController
{
    public function export(
        ExportarAlertaRequest $request,
        GetAlertasPanelQuery $query,
        AlertaCsvExporter $csv,
        AlertaReporteRendererContract $pdf,
        AuditRecorderContract $audit,
    ): Response|StreamedResponse {
        /** @var User $actor */
        $actor = $request->user();
        $data = $request->validated();
        $formato = (string) ($data['formato'] ?? 'excel');

        $payload = $query(
            filtros: $data,
            actor: $actor,
            page: 1,
            perPage: 50,
            todos: true,
        );

        $cantidad = count($payload['data']);
        $maximo = (int) config('reportes.alertas.export_max_rows', 10000);

        if ($cantidad > $maximo) {
            throw new ReporteExportacionMuyGrandeException;
        }

        $audit->registrarExportacion(
            recurso: 'reportes_alertas_proximo_pago',
            filtros: array_filter([
                'sucursal_id' => $data['sucursal_id'] ?? null,
                'tipo' => $data['tipo'] ?? null,
                'estado' => $data['estado'] ?? null,
                'incluir_atendidas' => $data['incluir_atendidas'] ?? null,
                'fecha_desde' => $data['fecha_desde'] ?? null,
                'fecha_hasta' => $data['fecha_hasta'] ?? null,
                'search' => $data['search'] ?? null,
                'formato' => $formato,
            ], static fn (mixed $valor): bool => $valor !== null && $valor !== ''),
            cantidad: $cantidad,
            sucursalId: $payload['sucursal_id'],
            usuarioId: $actor->id,
            ip: $request->ip(),
        );

        $base = 'alertas_proximo_pago_'.now()->format('Ymd');

        if ($formato === 'pdf') {
            $viewModel = new AlertaReporteViewModel(
                contenido: $payload,
                titulo: 'Alertas de próximo pago',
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
