<?php

namespace App\Modules\Pagos\Events\PlanCuotas;

use App\Modules\Pagos\Models\Cuota;
use App\Modules\Pagos\Models\PlanCuota;
use App\Modules\Pagos\Support\PlanCuotas\PlanCuotasSnapshot;

/**
 * Plan de cuotas modificado (08.05/RF-012, RF-014).
 */
final readonly class PlanCuotasActualizado implements PlanCuotasAuditEvent
{
    /**
     * @param  array<string, mixed>  $anteriores
     * @param  list<Cuota>  $cuotas
     */
    public function __construct(
        public PlanCuota $plan,
        public array $anteriores,
        public array $cuotas,
        public int $actorId,
        public ?string $ip = null,
    ) {}

    public function auditEntidad(): string
    {
        return 'plan_cuotas';
    }

    public function auditAccion(): string
    {
        return 'ACTUALIZAR';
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
        return false;
    }

    public function auditMotivo(): ?string
    {
        return null;
    }

    public function auditAnteriores(): ?array
    {
        return $this->anteriores;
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
