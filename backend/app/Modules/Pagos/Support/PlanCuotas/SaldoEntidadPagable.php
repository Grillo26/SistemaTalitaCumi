<?php

namespace App\Modules\Pagos\Support\PlanCuotas;

use App\Modules\Pagos\Contracts\PayableEntityResumen;

/**
 * Saldo actual de una entidad pagable antes de crear/modificar un plan
 * (08.05/RF-001, RF-003, RN-002).
 */
final readonly class SaldoEntidadPagable
{
    public function __construct(
        public PayableEntityResumen $entidad,
        public string $montoEsperado,
        public string $pagadoVigente,
        public string $saldo,
    ) {}
}
