<?php

namespace App\Modules\Pagos\Exceptions\PlanCuotas;

use App\Modules\Pagos\Exceptions\PagosDomainException;

/**
 * El plan no puede anularse por su estado actual.
 */
final class PlanCuotasTutorRequeridoException extends PagosDomainException
{
    public function __construct()
    {
        parent::__construct('El paciente no tiene un tutor principal activo. Asignalo antes de crear el plan de cuotas.');
    }

    public function status(): int
    {
        return 409;
    }

    public function errorCode(): string
    {
        return 'PLAN_CUOTAS_TUTOR_REQUERIDO';
    }
}
