<?php

namespace App\Modules\Pagos\Events\PlanCuotas;

use App\Modules\Pagos\Models\Cuota;
use App\Modules\Pagos\Models\Pago;
use App\Modules\Pagos\Models\PlanCuota;
use App\Modules\Pagos\Support\PlanCuotas\PlanCuotasSnapshot;

/**
 * Pago imputado a una cuota (08.05/RF-006, RF-014).
 */
final readonly class CuotaPagoImputado implements PlanCuotasAuditEvent
{
    public function __construct(
        public PlanCuota $plan,
        public Cuota $cuota,
        public Pago $pago,
        public string $monto,
        public int $actorId,
        public ?string $ip = null,
    ) {}

    public function auditEntidad(): string
    {
        return 'cuota';
    }

    public function auditAccion(): string
    {
        return 'IMPUTAR';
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
        return false;
    }

    public function auditMotivo(): ?string
    {
        return null;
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
            'pago_id' => (int) $this->pago->id,
            'numero_comprobante' => $this->pago->sucursal_codigo_snapshot.'-'.$this->pago->numero_correlativo,
            'monto' => $this->monto,
        ];
    }
}
