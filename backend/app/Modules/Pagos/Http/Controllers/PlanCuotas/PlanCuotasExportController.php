<?php

namespace App\Modules\Pagos\Http\Controllers\PlanCuotas;

use App\Models\User;
use App\Modules\Pagos\Exceptions\PagoExportacionMuyGrandeException;
use App\Modules\Pagos\Http\Requests\PlanCuotas\IndexPlanCuotasRequest;
use App\Modules\Pagos\Queries\PlanCuotas\ListPlanesCuotasQuery;
use App\Modules\Pagos\Support\PlanCuotas\PlanCuotasCsvExporter;
use App\Modules\Seguridad\Contracts\AuditRecorderContract;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * [08.05/RF-013, RNF-010] CSV de planes de cuotas. PDF pendiente.
 */
final class PlanCuotasExportController
{
    public function export(
        IndexPlanCuotasRequest $request,
        ListPlanesCuotasQuery $query,
        PlanCuotasCsvExporter $exporter,
        AuditRecorderContract $audit,
    ): StreamedResponse {
        /** @var User $actor */
        $actor = $request->user();
        $data = $request->validated();

        $builder = $query->builder(
            $data,
            $actor,
            (string) ($data['sort'] ?? 'created_at'),
            (string) ($data['direction'] ?? 'desc'),
        );
        $cantidad = $exporter->count($builder);
        $maximo = (int) config('pagos.export_max_rows', 10000);

        if ($cantidad > $maximo) {
            throw new PagoExportacionMuyGrandeException;
        }

        $audit->registrarExportacion(
            recurso: 'planes_cuotas',
            filtros: [
                'sucursal_id' => $data['sucursal_id'] ?? null,
                'paciente' => $data['paciente'] ?? null,
                'paciente_id' => $data['paciente_id'] ?? null,
                'estado' => $data['estado'] ?? null,
                'tipo_entidad' => $data['tipo_entidad'] ?? null,
                'entidad_id' => $data['entidad_id'] ?? null,
                'formato' => 'csv',
            ],
            cantidad: $cantidad,
            sucursalId: isset($data['sucursal_id']) ? (int) $data['sucursal_id'] : null,
            usuarioId: $actor->id,
            ip: $request->ip(),
        );

        $filename = 'planes_cuotas_'.now()->format('Ymd_His').'.csv';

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
