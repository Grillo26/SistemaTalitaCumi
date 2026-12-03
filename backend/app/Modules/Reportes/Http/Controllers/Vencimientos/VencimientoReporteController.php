<?php

namespace App\Modules\Reportes\Http\Controllers\Vencimientos;

use App\Models\User;
use App\Modules\Reportes\Http\Requests\Vencimientos\IndexVencimientoRequest;
use App\Modules\Reportes\Queries\Vencimientos\GetVencimientosReporteQuery;
use App\Modules\Reportes\Support\ReportesModule;
use App\Modules\Reportes\Support\Vencimientos\VencimientoAbilities;
use App\Modules\Seguridad\Contracts\AuditRecorderContract;
use Illuminate\Http\JsonResponse;

/**
 * [09.3/RF-001, RF-002, RF-003, RF-009, RF-010, RF-013, RF-014]
 * Reporte de inscripciones y paquetes vencidos o por vencer.
 */
final class VencimientoReporteController
{
    public function index(
        IndexVencimientoRequest $request,
        GetVencimientosReporteQuery $query,
        AuditRecorderContract $audit,
    ): JsonResponse {
        /** @var User $actor */
        $actor = $request->user();
        $data = $request->validated();

        $payload = $query(
            filtros: $data,
            actor: $actor,
            page: (int) ($data['page'] ?? 1),
            perPage: (int) ($data['per_page'] ?? 25),
        );

        $audit->registrarConsultaSensible(
            entidad: ReportesModule::ENTITY_VENCIMIENTOS,
            entidadId: 0,
            sucursalId: $payload['sucursal_id'],
            contexto: [
                'recurso' => 'reportes_vencimientos',
                'filtros' => $this->filtros($data),
                'cantidad' => (int) ($payload['resumen']['total'] ?? 0),
            ],
            usuarioId: $actor->id,
            ip: $request->ip(),
        );

        return response()->json($payload + [
            'can' => VencimientoAbilities::for($actor),
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function filtros(array $data): array
    {
        return array_filter([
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
        ], static fn (mixed $valor): bool => $valor !== null && $valor !== '');
    }
}
