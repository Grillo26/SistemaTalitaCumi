<?php

namespace App\Modules\Reportes\Exceptions;

/**
 * Los datos de la alerta no coinciden con la clave o con la entidad real.
 */
final class AlertaInvalidaException extends ReportesDomainException
{
    public function __construct(string $message = 'Los datos de la alerta no son válidos o la condición cambió.')
    {
        parent::__construct($message);
    }

    public function status(): int
    {
        return 422;
    }

    public function errorCode(): string
    {
        return 'ALERTA_INVALIDA';
    }
}
