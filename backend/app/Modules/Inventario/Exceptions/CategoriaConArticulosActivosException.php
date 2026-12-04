<?php

namespace App\Modules\Inventario\Exceptions;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class CategoriaConArticulosActivosException extends InventarioDomainException
{
    public function __construct(
        public readonly string $categoriaNombre,
        public readonly int $activeArticlesCount,
    ) {
        parent::__construct(
            'No se puede desactivar una categoría con artículos activos. Reasigná o dá de baja esos artículos primero.',
        );
    }

    public function status(): int
    {
        return 409;
    }

    public function errorCode(): string
    {
        return 'CATEGORIA_CON_ARTICULOS_ACTIVOS';
    }

    public function render(Request $request): JsonResponse
    {
        return response()->json([
            'message' => $this->getMessage(),
            'code' => $this->errorCode(),
            'active_articles_count' => $this->activeArticlesCount,
            'categoria' => ['nombre' => $this->categoriaNombre],
        ], $this->status());
    }
}
