<?php

namespace App\Modules\Inventario\Http\Controllers\Materiales;

use App\Models\User;
use App\Modules\Inventario\Contracts\MaterialReporteRendererContract;
use App\Modules\Inventario\Contracts\MaterialReporteViewModel;
use App\Modules\Inventario\Exceptions\MaterialExportacionMuyGrandeException;
use App\Modules\Inventario\Http\Requests\Materiales\ExportMaterialesRequest;
use App\Modules\Inventario\Queries\Materiales\GetMaterialesResumenQuery;
use App\Modules\Inventario\Queries\Materiales\ListMaterialesQuery;
use App\Modules\Inventario\Support\InventarioSettings;
use App\Modules\Inventario\Support\MaterialBranchScope;
use App\Modules\Inventario\Support\MaterialCsvExporter;
use App\Modules\Inventario\Support\MaterialReportePresenter;
use App\Modules\Organizacion\Contracts\BranchDirectoryContract;
use App\Modules\Organizacion\Support\BranchPermission;
use App\Modules\Seguridad\Contracts\AuditRecorderContract;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Exportación PDF/Excel del catálogo de materiales (10.2/RF-011).
 */
final class MaterialExportController
{
    public function export(
        ExportMaterialesRequest $request,
        ListMaterialesQuery $query,
        GetMaterialesResumenQuery $resumenQuery,
        MaterialBranchScope $branchScope,
        MaterialCsvExporter $csv,
        MaterialReporteRendererContract $pdf,
        InventarioSettings $settings,
        BranchDirectoryContract $branches,
        AuditRecorderContract $audit,
    ): Response|StreamedResponse {
        /** @var User $actor */
        $actor = $request->user();
        $data = $request->validated();
        $formato = (string) ($data['formato'] ?? 'excel');
        $hasGlobalScope = $actor->can(BranchPermission::GLOBAL_SCOPE);
        $sucursalId = $branchScope->seleccionar(
            $actor->id,
            isset($data['sucursal_id']) ? (int) $data['sucursal_id'] : null,
            $hasGlobalScope,
        );

        $materiales = $query->todos(
            search: $data['search'] ?? null,
            sucursalId: $sucursalId,
            categoriaId: isset($data['categoria_id']) ? (int) $data['categoria_id'] : null,
            estado: $data['estado'] ?? null,
            stockFiltro: $data['stock'] ?? null,
            sort: (string) ($data['sort'] ?? 'nombre'),
            direction: (string) ($data['direction'] ?? 'asc'),
        );

        $cantidad = $materiales->count();
        $maximo = (int) config('inventario.export_max_rows', 10000);

        if ($cantidad > $maximo) {
            throw new MaterialExportacionMuyGrandeException;
        }

        $filtros = array_filter([
            'search' => $data['search'] ?? null,
            'sucursal_id' => $sucursalId,
            'categoria_id' => $data['categoria_id'] ?? null,
            'estado' => $data['estado'] ?? null,
            'stock' => $data['stock'] ?? null,
            'formato' => $formato,
        ], static fn (mixed $valor): bool => $valor !== null && $valor !== '');

        $audit->registrarExportacion(
            recurso: 'catalogo_materiales',
            filtros: $filtros,
            cantidad: $cantidad,
            sucursalId: $sucursalId,
            usuarioId: $actor->id,
            ip: $request->ip(),
        );

        $base = 'catalogo_materiales_'.now()->format('Ymd');
        $sucursal = $branches->resumenes([$sucursalId])[$sucursalId] ?? null;
        $sucursalNombre = $sucursal?->nombre ?? '';

        if ($formato === 'pdf') {
            $contenido = [
                'data' => $materiales
                    ->map(static fn ($material): array => MaterialReportePresenter::material($material))
                    ->values()
                    ->all(),
                'resumen' => $resumenQuery($sucursalId),
                'sucursal' => $sucursal?->toArray(),
                'sucursal_id' => $sucursalId,
                'centro' => $settings->centro(),
                'filtros' => $filtros,
            ];

            $viewModel = new MaterialReporteViewModel(
                contenido: $contenido,
                titulo: 'Catálogo de materiales didácticos',
                generadoEn: now()->toIso8601String(),
                usuario: (string) $actor->name,
            );

            return response($pdf->render($viewModel), 200, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'attachment; filename="'.$base.'.pdf"',
                'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
                'Pragma' => 'no-cache',
                'X-Content-Type-Options' => 'nosniff',
            ]);
        }

        return response()->streamDownload(function () use ($materiales, $csv, $sucursalNombre): void {
            $handle = fopen('php://output', 'w');

            if ($handle === false) {
                return;
            }

            $csv->escribir($materiales, $handle, $sucursalNombre);
            fclose($handle);
        }, $base.'.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
