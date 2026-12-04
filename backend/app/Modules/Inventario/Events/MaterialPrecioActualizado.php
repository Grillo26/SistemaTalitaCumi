<?php

namespace App\Modules\Inventario\Events;

use Illuminate\Foundation\Events\Dispatchable;

final class MaterialPrecioActualizado
{
    use Dispatchable;

    /**
     * @param  array<string, mixed>  $before
     * @param  array<string, mixed>  $after
     * @param  array<string, mixed>  $historial
     */
    public function __construct(
        public readonly int $materialId,
        public readonly array $before,
        public readonly array $after,
        public readonly array $historial,
        public readonly ?int $actorId,
        public readonly ?string $ip,
    ) {}
}
