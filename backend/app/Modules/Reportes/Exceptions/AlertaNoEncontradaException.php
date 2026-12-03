<?php

namespace App\Modules\Reportes\Exceptions;

/**
 * La alerta o su atención no existe o no pertenece al alcance del usuario.
 */
final class AlertaNoEncontradaException extends ReportesDomainException
{
    public function __construct(string $message = 'La alerta no existe o no está disponible para tu sucursal.')
    {
        parent::__construct($message);
    }

    public function status(): int
    {
        return 404;
    }

    public function errorCode(): string
    {
        return 'ALERTA_NO_ENCONTRADA';
    }
}
