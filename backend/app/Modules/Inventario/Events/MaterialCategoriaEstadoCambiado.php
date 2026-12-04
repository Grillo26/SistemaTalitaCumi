<?php

namespace App\Modules\Inventario\Events;

use Illuminate\Foundation\Events\Dispatchable;

final class MaterialCategoriaEstadoCambiado
{
    use Dispatchable;

    /**
     * @param  array<string, mixed>  $before
     * @param  array<string, mixed>  $after
     */
    public function __construct(
        public readonly int $categoriaId,
        public readonly array $before,
        public readonly array $after,
        public readonly bool $activo,
        public readonly ?string $motivo,
        public readonly ?int $actorId,
        public readonly ?string $ip,
    ) {}
}
