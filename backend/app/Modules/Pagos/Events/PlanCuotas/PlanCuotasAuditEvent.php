<?php

namespace App\Modules\Pagos\Events\PlanCuotas;

/**
 * Contrato interno de los eventos auditables de 08.05.
 */
interface PlanCuotasAuditEvent
{
    public function auditEntidad(): string;

    public function auditAccion(): string;

    public function auditEntidadId(): ?int;

    public function auditSucursalId(): int;

    public function auditCritico(): bool;

    public function auditMotivo(): ?string;

    /**
     * @return array<string, mixed>|null
     */
    public function auditAnteriores(): ?array;

    /**
     * @return array<string, mixed>
     */
    public function auditNuevos(): array;
}
