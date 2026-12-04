<?php

namespace App\Modules\Inventario\Exceptions;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class MaterialCategoriaConMaterialesException extends InventarioDomainException
{
    public function __construct(
        public readonly string $categoriaNombre,
        public readonly int $activeMaterialsCount,
    ) {
        parent::__construct(
            'No se puede desactivar una categoría con materiales activos. Inactivá o reasigná esos materiales primero.',
        );
    }

    public function status(): int
    {
        return 409;
    }

    public function errorCode(): string
    {
        return 'MATERIAL_CATEGORIA_CON_MATERIALES';
    }

    public function render(Request $request): JsonResponse
    {
        return response()->json([
            'message' => $this->getMessage(),
            'code' => $this->errorCode(),
            'active_materials_count' => $this->activeMaterialsCount,
            'categoria' => ['nombre' => $this->categoriaNombre],
        ], $this->status());
    }
}
