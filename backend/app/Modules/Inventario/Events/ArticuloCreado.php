<?php

namespace App\Modules\Inventario\Events;

use Illuminate\Foundation\Events\Dispatchable;

final class ArticuloCreado
{
    use Dispatchable;

    /**
     * @param  array<string, mixed>  $snapshot
     */
    public function __construct(
        public readonly int $articuloId,
        public readonly array $snapshot,
        public readonly ?int $actorId,
        public readonly ?string $ip,
    ) {}
}
