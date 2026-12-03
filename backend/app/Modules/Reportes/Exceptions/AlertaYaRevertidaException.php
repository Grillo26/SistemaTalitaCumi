<?php

namespace App\Modules\Reportes\Exceptions;

/**
 * La atención ya fue revertida anteriormente.
 */
final class AlertaYaRevertidaException extends ReportesDomainException
{
    public function __construct(string $message = 'La atención ya fue revertida.')
    {
        parent::__construct($message);
    }

    public function status(): int
    {
        return 409;
    }

    public function errorCode(): string
    {
        return 'ALERTA_YA_REVERTIDA';
    }
}
