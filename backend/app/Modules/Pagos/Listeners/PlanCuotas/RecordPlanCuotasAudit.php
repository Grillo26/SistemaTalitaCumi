<?php

namespace App\Modules\Pagos\Listeners\PlanCuotas;

use App\Modules\Pagos\Events\PlanCuotas\PlanCuotasAuditEvent;
use App\Modules\Pagos\Exceptions\PlanCuotas\PlanCuotasAuditUnavailableException;
use App\Modules\Pagos\Models\BitacoraEntry;
use App\Modules\Pagos\Support\PagosModule;
use Throwable;

/**
 * Bitácora de planes de cuotas (08.05/RF-014, RN-011, RNF-012).
 *
 * Síncrona y fail-closed: si falla, la operación completa se revierte. Una
 * fila por la sucursal del plan; los snapshots no incluyen nombres de
 * pacientes.
 */
final class RecordPlanCuotasAudit
{
    public function handle(PlanCuotasAuditEvent $event): void
    {
        try {
            BitacoraEntry::query()->create([
                'usuario_id' => $event->actorId,
                'sucursal_id' => $event->auditSucursalId(),
                'accion' => $event->auditAccion(),
                'entidad' => $event->auditEntidad(),
                'entidad_id' => $event->auditEntidadId(),
                'datos_anteriores' => $event->auditAnteriores(),
                'datos_nuevos' => $event->auditNuevos(),
                'motivo' => $event->auditMotivo(),
                'ip' => $event->ip,
                'modulo' => PagosModule::AUDIT_MODULE,
                'resultado' => 'exito',
                'critico' => $event->auditCritico(),
            ]);
        } catch (Throwable $exception) {
            throw new PlanCuotasAuditUnavailableException($exception);
        }
    }
}
