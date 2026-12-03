<?php

namespace App\Modules\Reportes\Http\Controllers\Ingresos;

use App\Models\User;
use App\Modules\Reportes\Http\Requests\Ingresos\IndexIngresoReporteRequest;
use App\Modules\Reportes\Queries\Ingresos\GetIngresoReporteQuery;
use App\Modules\Reportes\Support\Ingresos\IngresoAuditContext;
use App\Modules\Reportes\Support\ReporteAbilities;
use App\Modules\Reportes\Support\ReportesModule;
use App\Modules\Seguridad\Contracts\AuditRecorderContract;
use Illuminate\Http\JsonResponse;

/**
 * [09.1/RF-001, RF-002, RF-007, RF-010, RF-011, RF-014]
 * Reporte de ingresos diario, semanal o por rango.
 */
final class IngresoReporteController
{
    public function index(
        IndexIngresoReporteRequest $request,
        GetIngresoReporteQuery $query,
        AuditRecorderContract $audit,
    ): JsonResponse {
        /** @var User $actor */
        $actor = $request->user();
        $data = $request->validated();

        $payload = $query($data, $actor);

        $audit->registrarConsultaSensible(
            entidad: ReportesModule::ENTITY_INGRESOS,
            entidadId: 0,
            sucursalId: IngresoAuditContext::sucursalId($payload),
            contexto: [
                'recurso' => 'reportes_ingresos',
                'filtros' => IngresoAuditContext::filtros($data, $payload),
                'cantidad' => (int) ($payload['resumen']['pagos_cantidad'] ?? 0),
            ],
            usuarioId: $actor->id,
            ip: $request->ip(),
        );

        return response()->json([
            'data' => $payload,
            'can' => ReporteAbilities::for($actor),
        ]);
    }
}
