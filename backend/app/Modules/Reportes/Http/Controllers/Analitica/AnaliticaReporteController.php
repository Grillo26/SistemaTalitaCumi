<?php

namespace App\Modules\Reportes\Http\Controllers\Analitica;

use App\Models\User;
use App\Modules\Reportes\Http\Requests\Analitica\IndexAnaliticaRequest;
use App\Modules\Reportes\Queries\Analitica\GetAnaliticaReporteQuery;
use App\Modules\Reportes\Support\Analitica\AnaliticaAbilities;
use App\Modules\Reportes\Support\ReportesModule;
use App\Modules\Seguridad\Contracts\AuditRecorderContract;
use Illuminate\Http\JsonResponse;

/**
 * [09.4/RF-001, RF-002, RF-004, RF-005, RF-006, RF-007, RF-013]
 */
final class AnaliticaReporteController
{
    public function index(
        IndexAnaliticaRequest $request,
        GetAnaliticaReporteQuery $query,
        AuditRecorderContract $audit,
    ): JsonResponse {
        /** @var User $actor */
        $actor = $request->user();
        $data = $request->validated();

        $payload = $query($data, $actor);

        $audit->registrarConsultaSensible(
            entidad: ReportesModule::ENTITY_ANALITICA,
            entidadId: 0,
            sucursalId: isset($data['sucursal_id']) ? (int) $data['sucursal_id'] : null,
            contexto: [
                'recurso' => 'reportes_analitica',
                'filtros' => $this->filtros($data),
                'cantidad' => count($payload['filas'] ?? []),
            ],
            usuarioId: $actor->id,
            ip: $request->ip(),
        );

        return response()->json($payload + [
            'can' => AnaliticaAbilities::for($actor),
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function filtros(array $data): array
    {
        return array_filter([
            'agrupacion' => $data['agrupacion'] ?? null,
            'sucursal_id' => $data['sucursal_id'] ?? null,
            'servicio_id' => $data['servicio_id'] ?? null,
            'profesional_id' => $data['profesional_id'] ?? null,
            'periodo_desde' => $data['periodo_desde'] ?? null,
            'periodo_hasta' => $data['periodo_hasta'] ?? null,
            'comparar' => $data['comparar'] ?? null,
            'comparar_desde' => $data['comparar_desde'] ?? null,
            'comparar_hasta' => $data['comparar_hasta'] ?? null,
        ], static fn (mixed $valor): bool => $valor !== null && $valor !== '');
    }
}
