<?php

namespace App\Modules\Pagos\Http\Controllers\Anulaciones;

use App\Models\User;
use App\Modules\Pagos\Exceptions\PagoExportacionMuyGrandeException;
use App\Modules\Pagos\Http\Requests\Anulaciones\IndexAnulacionRequest;
use App\Modules\Pagos\Queries\Anulaciones\GetAnulacionOpcionesQuery;
use App\Modules\Pagos\Queries\Anulaciones\ListAnulacionesQuery;
use App\Modules\Pagos\Support\Anulaciones\AnulacionAbilities;
use App\Modules\Pagos\Support\Anulaciones\AnulacionCsvExporter;
use App\Modules\Pagos\Support\Anulaciones\AnulacionPresenter;
use App\Modules\Seguridad\Contracts\AuditRecorderContract;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * [08.04/RF-012, RF-013, RNF-010] Listado, opciones y exportación CSV.
 * Sin PDF: `can.pdf=false` hasta que exista un renderizador autorizado.
 */
final class AnulacionListadoController
{
    public function index(IndexAnulacionRequest $request, ListAnulacionesQuery $query): JsonResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $data = $request->validated();
        $resultado = $query(
            $data,
            $actor,
            (int) ($data['page'] ?? 1),
            (int) ($data['per_page'] ?? 20),
            (string) ($data['sort'] ?? 'anulado_en'),
            (string) ($data['direction'] ?? 'desc'),
        );

        $paginador = $resultado['paginador'];

        return response()->json([
            'data' => collect($paginador->items())
                ->map(static fn ($anulacion): array => AnulacionPresenter::fila($anulacion))
                ->values(),
            'links' => [
                'first' => $paginador->url(1),
                'last' => $paginador->url($paginador->lastPage()),
                'prev' => $paginador->previousPageUrl(),
                'next' => $paginador->nextPageUrl(),
            ],
            'meta' => [
                'current_page' => $paginador->currentPage(),
                'last_page' => $paginador->lastPage(),
                'per_page' => $paginador->perPage(),
                'total' => $paginador->total(),
                'from' => $paginador->firstItem(),
                'to' => $paginador->lastItem(),
            ],
            'resumen' => $resultado['resumen'],
            'can' => AnulacionAbilities::for($actor),
        ]);
    }

    public function opciones(Request $request, GetAnulacionOpcionesQuery $query): JsonResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        return response()->json([
            'data' => $query($actor),
            'can' => AnulacionAbilities::for($actor),
        ]);
    }

    public function exportar(
        IndexAnulacionRequest $request,
        ListAnulacionesQuery $query,
        AnulacionCsvExporter $exporter,
        AuditRecorderContract $audit,
    ): StreamedResponse {
        /** @var User $actor */
        $actor = $request->user();
        $data = $request->validated();

        $builder = $query->builder(
            $data,
            $actor,
            (string) ($data['sort'] ?? 'anulado_en'),
            (string) ($data['direction'] ?? 'desc'),
        );
        $cantidad = $exporter->count($builder);
        $maximo = (int) config('pagos.export_max_rows', 10000);

        if ($cantidad > $maximo) {
            throw new PagoExportacionMuyGrandeException;
        }

        $audit->registrarExportacion(
            recurso: 'anulaciones_pagos',
            filtros: [
                'sucursal_id' => $data['sucursal_id'] ?? null,
                'periodo_desde' => $data['periodo_desde'] ?? null,
                'periodo_hasta' => $data['periodo_hasta'] ?? null,
                'paciente_id' => $data['paciente_id'] ?? null,
                'paciente' => $data['paciente'] ?? null,
                'motivo_id' => $data['motivo_id'] ?? null,
                'formato' => 'csv',
            ],
            cantidad: $cantidad,
            sucursalId: isset($data['sucursal_id']) ? (int) $data['sucursal_id'] : null,
            usuarioId: $actor->id,
            ip: $request->ip(),
        );

        $filename = 'anulaciones_'.now()->format('Ymd_His').'.csv';

        return response()->streamDownload(function () use ($builder, $exporter): void {
            $handle = fopen('php://output', 'w');

            if ($handle === false) {
                return;
            }

            $exporter->write($builder, $handle);
            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
