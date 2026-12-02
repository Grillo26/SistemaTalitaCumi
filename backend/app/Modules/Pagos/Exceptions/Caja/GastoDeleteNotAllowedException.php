<?php

namespace App\Modules\Pagos\Exceptions\Caja;

use App\Modules\Pagos\Exceptions\PagosDomainException;

final class GastoDeleteNotAllowedException extends PagosDomainException
{
    public function __construct(string $message = 'Los gastos no se eliminan: se anulan con motivo (08.03/RN-004).')
    {
        parent::__construct($message);
    }

    public function status(): int
    {
        return 409;
    }

    public function errorCode(): string
    {
        return 'GASTO_DELETE_NOT_ALLOWED';
    }
}
