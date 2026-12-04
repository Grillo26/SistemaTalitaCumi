<?php

namespace App\Modules\Inventario\Http\Controllers;

use App\Models\User;
use App\Modules\Inventario\Contracts\InventarioReporteRendererContract;
use App\Modules\Inventario\Contracts\InventarioReporteViewModel;
use App\Modules\Inventario\Exceptions\InventarioExportacionMuyGrandeException;
use App\Modules\Inventario\Http\Requests\ExportConteosRequest;
use App\Modules\Inventario\Queries\GetArticuloQuery;
use App\Modules\Inventario\Queries\ListConteosQuery;
use App\Modules\Inventario\Support\InventarioCsvExporter;
use App\Modules\Inventario\Support\InventarioReportePresenter;
use App\Modules\Inventario\Support\InventarioSettings;
use App\Modules\Organizacion\Support\BranchPermission;
use App\Modules\Seguridad\Contracts\AuditRecorderContract;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Exportación PDF/Excel del historial de conteos (10.1/RF-010, RF-011).
 */
final class ConteoExportController
{
    public function export(
        int $id,
        ExportConteosRequest $request,
        GetArticuloQuery $getArticulo,
        ListConteosQuery $listConteos,
        InventarioCsvExporter $csv,
        InventarioReporteRendererContract $pdf,
        InventarioSettings $settings,
        AuditRecorderContract $audit,
    ): Response|StreamedResponse {
        /** @var User $actor */
        $actor = $request->user();
        $formato = (string) $request->validated('formato');
        $hasGlobalScope = $actor->can(BranchPermission::GLOBAL_SCOPE);

        $articulo = $getArticulo($id, $actor->id, $hasGlobalScope);
        $conteos = $listConteos->todos($id, $actor->id, $hasGlobalScope);

        $cantidad = $conteos->count();
        $maximo = (int) config('inventario.export_max_rows', 10000);

        if ($cantidad > $maximo) {
            throw new InventarioExportacionMuyGrandeException;
        }

        $audit->registrarExportacion(
            recurso: 'inventario_historial',
            filtros: ['articulo_id' => $id, 'formato' => $formato],
            cantidad: $cantidad,
            sucursalId: (int) $articulo->sucursal_id,
            usuarioId: $actor->id,
            ip: $request->ip(),
        );

        $base = 'inventario_historial_'.$id.'_'.now()->format('Ymd');

        if ($formato === 'pdf') {
            $contenido = [
                'articulo' => InventarioReportePresenter::articulo($articulo),
                'data' => $conteos
                    ->map(static fn ($conteo): array => InventarioReportePresenter::conteo($conteo))
                    ->values()
                    ->all(),
                'centro' => $settings->centro(),
            ];

            $viewModel = new InventarioReporteViewModel(
                contenido: $contenido,
                titulo: 'Historial de conteos',
                generadoEn: now()->toIso8601String(),
                usuario: (string) $actor->name,
                tipo: 'historial',
            );

            return response($pdf->render($viewModel), 200, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'attachment; filename="'.$base.'.pdf"',
                'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
                'Pragma' => 'no-cache',
                'X-Content-Type-Options' => 'nosniff',
            ]);
        }

        return response()->streamDownload(function () use ($articulo, $conteos, $csv): void {
            $handle = fopen('php://output', 'w');

            if ($handle === false) {
                return;
            }

            $csv->escribirHistorial($articulo, $conteos, $handle);
            fclose($handle);
        }, $base.'.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
