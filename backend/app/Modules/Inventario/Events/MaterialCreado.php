<?php

namespace App\Modules\Inventario\Events;

use Illuminate\Foundation\Events\Dispatchable;

final class MaterialCreado
{
    use Dispatchable;

    /**
     * @param  array<string, mixed>  $snapshot
     * @param  array<string, mixed>  $precio
     * @param  list<array<string, mixed>>  $stocks
     */
    public function __construct(
        public readonly int $materialId,
        public readonly array $snapshot,
        public readonly array $precio,
        public readonly array $stocks,
        public readonly ?int $actorId,
        public readonly ?string $ip,
    ) {}
}
