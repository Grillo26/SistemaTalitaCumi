<?php

namespace App\Modules\Pagos\Events\PlanCuotas;

use App\Modules\Pagos\Models\Cuota;
use App\Modules\Pagos\Models\PlanCuota;
use App\Modules\Pagos\Support\PlanCuotas\PlanCuotasSnapshot;

/**
 * Cuota anulada (08.05/RF-010, RF-014).
 */
final readonly class CuotaAnulada implements PlanCuotasAuditEvent
{
    public function __construct(
        public PlanCuota $plan,
        public Cuota $cuota,
        public string $motivo,
        public int $actorId,
        public ?string $ip = null,
    ) {}

    public function auditEntidad(): string
    {
        return 'cuota';
    }

    public function auditAccion(): string
    {
        return 'ANULAR';
    }

    public function auditEntidadId(): ?int
    {
        return (int) $this->cuota->id;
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
            'cuota' => PlanCuotasSnapshot::cuota($this->cuota),
            'plan' => PlanCuotasSnapshot::plan($this->plan),
        ];
    }
}
