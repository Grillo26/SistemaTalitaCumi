<?php

namespace App\Modules\Pagos\Exceptions\PlanCuotas;

use App\Modules\Pagos\Exceptions\PagosDomainException;

/**
 * El plan solo aplica a inscripciones a salas o paquetes de sesiones
 * (08.05/RF-001).
 */
final class PlanCuotasEntidadInvalidaException extends PagosDomainException
{
    public function __construct()
    {
        parent::__construct('El plan de cuotas solo aplica a inscripciones a salas o paquetes de sesiones.');
    }

    public function status(): int
    {
        return 422;
    }

    public function errorCode(): string
    {
        return 'PLAN_CUOTAS_ENTIDAD_INVALIDA';
    }
}
