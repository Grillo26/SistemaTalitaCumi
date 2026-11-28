<?php

namespace App\Modules\Pagos\Exceptions\Comprobantes;

use App\Modules\Pagos\Exceptions\PagosDomainException;

final class ComprobanteYaEntregadoException extends PagosDomainException
{
    public function __construct()
    {
        parent::__construct('El comprobante original ya fue entregado. Usá la reimpresión.');
    }

    public function status(): int
    {
        return 409;
    }

    public function errorCode(): string
    {
        return 'COMPROBANTE_YA_ENTREGADO';
    }
}
