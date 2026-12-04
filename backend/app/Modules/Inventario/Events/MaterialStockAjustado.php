<?php

namespace App\Modules\Inventario\Events;

use Illuminate\Foundation\Events\Dispatchable;

final class MaterialStockAjustado
{
    use Dispatchable;

    /**
     * @param  array<string, mixed>  $before
     * @param  array<string, mixed>  $after
     * @param  array<string, mixed>  $movimiento
     */
    public function __construct(
        public readonly int $materialId,
        public readonly int $sucursalId,
        public readonly array $before,
        public readonly array $after,
        public readonly array $movimiento,
        public readonly ?int $actorId,
        public readonly ?string $ip,
    ) {}
}
