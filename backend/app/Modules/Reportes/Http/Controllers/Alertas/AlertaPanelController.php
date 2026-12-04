<?php

namespace App\Modules\Reportes\Http\Controllers\Alertas;

use App\Models\User;
use App\Modules\Reportes\Http\Requests\Alertas\IndexAlertaRequest;
use App\Modules\Reportes\Queries\Alertas\GetAlertasPanelQuery;
use App\Modules\Reportes\Support\Alertas\AlertaAbilities;
use App\Modules\Reportes\Support\ReportesModule;
use App\Modules\Seguridad\Contracts\AuditRecorderContract;
use Illuminate\Http\JsonResponse;

/**
 * [09.2/RF-002, RF-003, RF-004, RF-010, RF-014]
 * Panel unificado de alertas de próximo pago.
 */
final class AlertaPanelController
{
    public function index(
        IndexAlertaRequest $request,
        GetAlertasPanelQuery $query,
        AuditRecorderContract $audit,
    ): JsonResponse {
        /** @var User $actor */
        $actor = $request->user();
        $data = $request->validated();

        $payload = $query(
            filtros: $data,
            actor: $actor,
            page: (int) ($data['page'] ?? 1),
            perPage: (int) ($data['per_page'] ?? 20),
        );

        $audit->registrarConsultaSensible(
            entidad: ReportesModule::ENTITY_ALERTAS,
            entidadId: 0,
            sucursalId: $payload['sucursal_id'],
            contexto: [
                'recurso' => 'alertas_proximo_pago',
                'filtros' => $this->filtros($data),
                'cantidad' => (int) ($payload['resumen']['total'] ?? 0),
            ],
            usuarioId: $actor->id,
            ip: $request->ip(),
        );

        return response()->json($payload + [
            'can' => AlertaAbilities::for($actor),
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
            'tipo' => $data['tipo'] ?? null,
            'estado' => $data['estado'] ?? null,
            'incluir_atendidas' => $data['incluir_atendidas'] ?? null,
            'fecha_desde' => $data['fecha_desde'] ?? null,
            'fecha_hasta' => $data['fecha_hasta'] ?? null,
            'search' => $data['search'] ?? null,
        ], static fn (mixed $valor): bool => $valor !== null && $valor !== '');
    }
}
