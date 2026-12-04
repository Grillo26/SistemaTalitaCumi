<?php

namespace App\Modules\Inventario\Events;

use Illuminate\Foundation\Events\Dispatchable;

final class VentaMaterialRegistrada
{
    use Dispatchable;

    /**
     * @param  array<string, mixed>  $snapshot
     * @param  array<string, mixed>  $pago
     */
    public function __construct(
        public readonly int $ventaId,
        public readonly array $snapshot,
        public readonly array $pago,
        public readonly ?int $actorId,
        public readonly ?string $ip,
    ) {}
}
