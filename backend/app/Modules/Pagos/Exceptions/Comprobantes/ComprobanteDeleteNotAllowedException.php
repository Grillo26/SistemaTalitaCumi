<?php

namespace App\Modules\Pagos\Exceptions\Comprobantes;

use App\Modules\Pagos\Exceptions\PagosDomainException;

final class ComprobanteDeleteNotAllowedException extends PagosDomainException
{
    public function __construct()
    {
        parent::__construct('Los comprobantes no se eliminan; se conservan para auditoría (08.02/RN-006).');
    }

    public function status(): int
    {
        return 409;
    }

    public function errorCode(): string
    {
        return 'COMPROBANTE_DELETE_NOT_ALLOWED';
    }
}
