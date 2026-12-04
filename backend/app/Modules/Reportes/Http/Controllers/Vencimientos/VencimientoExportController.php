<?php

namespace App\Modules\Reportes\Http\Controllers\Vencimientos;

use App\Models\User;
use App\Modules\Reportes\Contracts\Vencimientos\VencimientoReporteRendererContract;
use App\Modules\Reportes\Contracts\Vencimientos\VencimientoReporteViewModel;
use App\Modules\Reportes\Exceptions\ReporteExportacionMuyGrandeException;
use App\Modules\Reportes\Http\Requests\Vencimientos\ExportarVencimientoRequest;
use App\Modules\Reportes\Queries\Vencimientos\GetVencimientosReporteQuery;
use App\Modules\Reportes\Support\Vencimientos\VencimientoCsvExporter;
use App\Modules\Seguridad\Contracts\AuditRecorderContract;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * [09.3/RF-006, RF-007, RNF-012] Exportación PDF/Excel del reporte.
 */
final class VencimientoExportController
{
    public function export(
        ExportarVencimientoRequest $request,
        GetVencimientosReporteQuery $query,
        VencimientoCsvExporter $csv,
        VencimientoReporteRendererContract $pdf,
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
        $maximo = (int) config('reportes.vencimientos.export_max_rows', 10000);

        if ($formato !== 'pdf' && $cantidad > $maximo) {
            throw new ReporteExportacionMuyGrandeException;
        }

        $filtros = array_filter([
            'sucursal_id' => $data['sucursal_id'] ?? null,
            'tipo_entidad' => $data['tipo_entidad'] ?? null,
            'estado' => $data['estado'] ?? null,
            'renovacion' => $data['renovacion'] ?? null,
            'area_id' => $data['area_id'] ?? null,
            'servicio_id' => $data['servicio_id'] ?? null,
            'profesional_id' => $data['profesional_id'] ?? null,
            'periodo_desde' => $data['periodo_desde'] ?? null,
            'periodo_hasta' => $data['periodo_hasta'] ?? null,
            'search' => $data['search'] ?? null,
            'incluir_retiradas' => $data['incluir_retiradas'] ?? null,
            'formato' => $formato,
        ], static fn (mixed $valor): bool => $valor !== null && $valor !== '');

        $audit->registrarExportacion(
            recurso: 'reportes_vencimientos',
            filtros: $filtros,
            cantidad: $cantidad,
            sucursalId: $payload['sucursal_id'],
            usuarioId: $actor->id,
            ip: $request->ip(),
        );

        $base = 'reporte_vencimientos_'.($data['estado'] ?? 'todos').'_'.now()->format('Ymd');

        if ($formato === 'pdf') {
            $viewModel = new VencimientoReporteViewModel(
                contenido: $payload,
                titulo: 'Inscripciones vencidas y por vencer',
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
