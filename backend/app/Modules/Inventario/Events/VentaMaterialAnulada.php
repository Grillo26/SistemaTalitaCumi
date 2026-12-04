<?php

namespace App\Modules\Inventario\Events;

use Illuminate\Foundation\Events\Dispatchable;

final class VentaMaterialAnulada
{
    use Dispatchable;

    /**
     * @param  array<string, mixed>  $before
     * @param  array<string, mixed>  $snapshot
     */
    public function __construct(
        public readonly int $ventaId,
        public readonly array $before,
        public readonly array $snapshot,
        public readonly int $actorId,
        public readonly ?string $ip,
    ) {}
}
