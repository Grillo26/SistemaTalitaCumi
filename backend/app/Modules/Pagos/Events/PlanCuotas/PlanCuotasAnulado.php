<?php

namespace App\Modules\Pagos\Events\PlanCuotas;

use App\Modules\Pagos\Models\Cuota;
use App\Modules\Pagos\Models\PlanCuota;
use App\Modules\Pagos\Support\PlanCuotas\PlanCuotasSnapshot;

/**
 * Plan de cuotas anulado (08.05/RN-006, RF-014).
 */
final readonly class PlanCuotasAnulado implements PlanCuotasAuditEvent
{
    /**
     * @param  list<Cuota>  $cuotas
     */
    public function __construct(
        public PlanCuota $plan,
        public array $cuotas,
        public string $motivo,
        public int $actorId,
        public ?string $ip = null,
    ) {}

    public function auditEntidad(): string
    {
        return 'plan_cuotas';
    }

    public function auditAccion(): string
    {
        return 'ANULAR';
    }

    public function auditEntidadId(): ?int
    {
        return (int) $this->plan->id;
    }

    public function auditSucursalId(): int
    {
        return (int) $this->plan->sucursal_id;
    }

    public function auditCritico(): bool
    {
        return true;
    }

    public function auditMotivo(): ?string
    {
        return $this->motivo;
    }

    public function auditAnteriores(): ?array
    {
        return null;
    }

    public function auditNuevos(): array
    {
        return [
            'plan' => PlanCuotasSnapshot::plan($this->plan),
            'cuotas' => array_map(
                static fn (Cuota $cuota): array => PlanCuotasSnapshot::cuota($cuota),
                $this->cuotas,
            ),
        ];
    }
}
