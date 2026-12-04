<?php

namespace App\Modules\Inventario\Exceptions;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class MaterialConVentasEdicionBloqueadaException extends InventarioDomainException
{
    /**
     * @param  list<string>  $campos
     */
    public function __construct(public readonly array $campos = [])
    {
        parent::__construct(
            'El material tiene ventas registradas: solo se pueden cambiar el precio y el estado.',
        );
    }

    public function status(): int
    {
        return 409;
    }

    public function errorCode(): string
    {
        return 'MATERIAL_CON_VENTAS_EDICION_BLOQUEADA';
    }

    public function render(Request $request): JsonResponse
    {
        return response()->json([
            'message' => $this->getMessage(),
            'code' => $this->errorCode(),
            'campos' => $this->campos,
        ], $this->status());
    }
}
