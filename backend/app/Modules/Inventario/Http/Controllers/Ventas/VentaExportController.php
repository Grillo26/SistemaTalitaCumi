<?php

namespace App\Modules\Inventario\Http\Controllers\Ventas;

use App\Models\User;
use App\Modules\Inventario\Contracts\VentaReporteRendererContract;
use App\Modules\Inventario\Contracts\VentaReporteViewModel;
use App\Modules\Inventario\Exceptions\VentaExportacionMuyGrandeException;
use App\Modules\Inventario\Http\Requests\Ventas\ExportVentasRequest;
use App\Modules\Inventario\Queries\Ventas\GetVentasResumenQuery;
use App\Modules\Inventario\Queries\Ventas\ListVentasQuery;
use App\Modules\Inventario\Support\InventarioSettings;
use App\Modules\Inventario\Support\MaterialBranchScope;
use App\Modules\Inventario\Support\VentaCsvExporter;
use App\Modules\Inventario\Support\VentaReportePresenter;
use App\Modules\Organizacion\Contracts\BranchDirectoryContract;
use App\Modules\Organizacion\Support\BranchPermission;
use App\Modules\Seguridad\Contracts\AuditRecorderContract;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Exportación PDF/Excel del reporte de ventas (10.3/RF-015).
 */
final class VentaExportController
{
    public function export(
        ExportVentasRequest $request,
        ListVentasQuery $query,
        GetVentasResumenQuery $resumenQuery,
        MaterialBranchScope $branchScope,
        VentaCsvExporter $csv,
        VentaReporteRendererContract $pdf,
        InventarioSettings $settings,
        BranchDirectoryContract $branches,
        AuditRecorderContract $audit,
    ): Response|StreamedResponse {
        /** @var User $actor */
        $actor = $request->user();
        $filtros = $request->validated();
        $formato = (string) ($filtros['formato'] ?? 'excel');
        $hasGlobalScope = $actor->can(BranchPermission::GLOBAL_SCOPE);

        if (isset($filtros['sucursal_id']) && $filtros['sucursal_id'] !== null) {
            $branchScope->assertAcceso($actor->id, (int) $filtros['sucursal_id'], $hasGlobalScope);
        }

        $ventas = $query->todos(
            $filtros,
            $actor,
            (string) ($filtros['sort'] ?? 'fecha_venta'),
            (string) ($filtros['direction'] ?? 'desc'),
        );

        $cantidad = $ventas->count();
        $maximo = (int) config('inventario.export_max_rows', 10000);

        if ($cantidad > $maximo) {
            throw new VentaExportacionMuyGrandeException;
        }

        $filtrosAuditoria = array_filter([
            'search' => $filtros['search'] ?? null,
            'sucursal_id' => $filtros['sucursal_id'] ?? null,
            'paciente_id' => $filtros['paciente_id'] ?? null,
            'material_id' => $filtros['material_id'] ?? null,
            'estado' => $filtros['estado'] ?? null,
            'periodo_desde' => $filtros['periodo_desde'] ?? null,
            'periodo_hasta' => $filtros['periodo_hasta'] ?? null,
            'formato' => $formato,
        ], static fn (mixed $valor): bool => $valor !== null && $valor !== '');

        $audit->registrarExportacion(
            recurso: 'ventas_materiales',
            filtros: $filtrosAuditoria,
            cantidad: $cantidad,
            sucursalId: isset($filtros['sucursal_id']) ? (int) $filtros['sucursal_id'] : null,
            usuarioId: $actor->id,
            ip: $request->ip(),
        );

        $base = 'ventas_materiales_'.now()->format('Ymd');
        $sucursalId = isset($filtros['sucursal_id']) ? (int) $filtros['sucursal_id'] : null;
        $sucursal = $sucursalId === null
            ? null
            : ($branches->resumenes([$sucursalId])[$sucursalId] ?? null);

        if ($formato === 'pdf') {
            $contenido = [
                'data' => $ventas
                    ->map(static fn ($venta): array => VentaReportePresenter::venta($venta))
                    ->values()
                    ->all(),
                'resumen' => $resumenQuery($filtros, $actor),
                'sucursal' => $sucursal?->toArray(),
                'sucursal_id' => $sucursalId,
                'centro' => $settings->centro(),
                'filtros' => $filtrosAuditoria,
                'leyenda' => 'Este documento no es factura.',
            ];

            $viewModel = new VentaReporteViewModel(
                contenido: $contenido,
                titulo: 'Reporte de ventas de materiales',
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

        return response()->streamDownload(function () use ($ventas, $csv): void {
            $handle = fopen('php://output', 'w');

            if ($handle === false) {
                return;
            }

            $csv->escribir($ventas, $handle);
            fclose($handle);
        }, $base.'.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
