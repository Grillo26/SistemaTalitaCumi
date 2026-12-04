<?php

namespace App\Modules\Inventario\Exceptions;

final class InventarioConcurrencyException extends InventarioDomainException
{
    public function __construct(string $entityLabel = 'registro')
    {
        parent::__construct(
            "El {$entityLabel} fue modificado por otra persona. Recargá los datos e intentá nuevamente.",
        );
    }

    public function status(): int
    {
        return 409;
    }

    public function errorCode(): string
    {
        return 'INVENTARIO_VERSION_CONFLICTO';
    }
}
