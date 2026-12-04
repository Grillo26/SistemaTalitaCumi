<?php

namespace App\Modules\Reportes\Exceptions;

use Throwable;

/**
 * La bitácora de la atención o reversión no está disponible
 * (09.2/RF-014, RNF-012). La operación completa se revierte.
 */
final class AlertaAuditUnavailableException extends ReportesDomainException
{
    public function __construct(Throwable $previous)
    {
        parent::__construct(
            'No se pudo registrar la operación de la alerta en la bitácora. La operación fue cancelada.',
            0,
            $previous,
        );
    }

    public function status(): int
    {
        return 503;
    }

    public function errorCode(): string
    {
        return 'AUDIT_UNAVAILABLE';
    }
}
