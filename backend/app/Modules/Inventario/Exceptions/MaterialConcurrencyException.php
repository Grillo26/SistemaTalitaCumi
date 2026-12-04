<?php

namespace App\Modules\Inventario\Exceptions;

final class MaterialConcurrencyException extends InventarioDomainException
{
    public function __construct(string $entityLabel = 'material')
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
        return 'MATERIAL_VERSION_CONFLICTO';
    }
}
