<?php

namespace App\Modules\Inventario\Http\Controllers;

use App\Models\User;
use App\Modules\Inventario\Contracts\InventarioReporteRendererContract;
use App\Modules\Inventario\Contracts\InventarioReporteViewModel;
use App\Modules\Inventario\Exceptions\InventarioExportacionMuyGrandeException;
use App\Modules\Inventario\Http\Requests\ExportArticulosRequest;
use App\Modules\Inventario\Queries\GetInventarioResumenQuery;
use App\Modules\Inventario\Queries\ListArticulosQuery;
use App\Modules\Inventario\Support\InventarioCsvExporter;
use App\Modules\Inventario\Support\InventarioReportePresenter;
use App\Modules\Inventario\Support\InventarioSettings;
use App\Modules\Organizacion\Support\BranchPermission;
use App\Modules\Seguridad\Contracts\AuditRecorderContract;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Exportación PDF/Excel del listado de inventario (10.1/RF-010, RF-011).
 */
final class ArticuloExportController
{
    public function export(
        ExportArticulosRequest $request,
        ListArticulosQuery $query,
        GetInventarioResumenQuery $resumenQuery,
        InventarioCsvExporter $csv,
        InventarioReporteRendererContract $pdf,
        InventarioSettings $settings,
        AuditRecorderContract $audit,
    ): Response|StreamedResponse {
        /** @var User $actor */
        $actor = $request->user();
        $data = $request->validated();
        $formato = (string) ($data['formato'] ?? 'excel');
        $sucursalId = isset($data['sucursal_id']) ? (int) $data['sucursal_id'] : null;
        $categoriaId = isset($data['categoria_id']) ? (int) $data['categoria_id'] : null;
        $faltantes = (bool) ($data['faltantes'] ?? false);

        $articulos = $query->todos(
            search: $data['search'] ?? null,
            sucursalId: $sucursalId,
            categoriaId: $categoriaId,
            estado: $data['estado'] ?? null,
            faltantes: $faltantes,
            sort: (string) ($data['sort'] ?? 'nombre'),
            direction: (string) ($data['direction'] ?? 'asc'),
            actorId: $actor->id,
            hasGlobalScope: $actor->can(BranchPermission::GLOBAL_SCOPE),
        );

        $cantidad = $articulos->count();
        $maximo = (int) config('inventario.export_max_rows', 10000);

        if ($cantidad > $maximo) {
            throw new InventarioExportacionMuyGrandeException;
        }

        $filtros = array_filter([
            'search' => $data['search'] ?? null,
            'sucursal_id' => $sucursalId,
            'categoria_id' => $categoriaId,
            'estado' => $data['estado'] ?? null,
            'faltantes' => $faltantes ?: null,
            'formato' => $formato,
        ], static fn (mixed $valor): bool => $valor !== null && $valor !== '');

        $audit->registrarExportacion(
            recurso: 'inventario_general',
            filtros: $filtros,
            cantidad: $cantidad,
            sucursalId: $sucursalId,
            usuarioId: $actor->id,
            ip: $request->ip(),
        );

        $base = ($faltantes ? 'inventario_faltantes_' : 'inventario_general_').now()->format('Ymd');

        if ($formato === 'pdf') {
            $resumen = $resumenQuery(
                actorId: $actor->id,
                hasGlobalScope: $actor->can(BranchPermission::GLOBAL_SCOPE),
                sucursalId: $sucursalId,
            );

            $contenido = [
                'data' => $articulos
                    ->map(static fn ($articulo): array => InventarioReportePresenter::articulo($articulo))
                    ->values()
                    ->all(),
                'resumen' => $resumen,
                'centro' => $settings->centro(),
                'filtros' => $filtros,
            ];

            $viewModel = new InventarioReporteViewModel(
                contenido: $contenido,
                titulo: $faltantes ? 'Reporte de faltantes' : 'Inventario general',
                generadoEn: now()->toIso8601String(),
                usuario: (string) $actor->name,
                tipo: 'articulos',
            );

            return response($pdf->render($viewModel), 200, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'attachment; filename="'.$base.'.pdf"',
                'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
                'Pragma' => 'no-cache',
                'X-Content-Type-Options' => 'nosniff',
            ]);
        }

        return response()->streamDownload(function () use ($articulos, $csv): void {
            $handle = fopen('php://output', 'w');

            if ($handle === false) {
                return;
            }

            $csv->escribirArticulos($articulos, $handle);
            fclose($handle);
        }, $base.'.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
