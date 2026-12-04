<?php

namespace App\Modules\Inventario\Events;

use Illuminate\Foundation\Events\Dispatchable;

final class ArticuloDadoDeBaja
{
    use Dispatchable;

    /**
     * @param  array<string, mixed>  $before
     * @param  array<string, mixed>  $after
     * @param  array<string, mixed>  $conteo
     */
    public function __construct(
        public readonly int $articuloId,
        public readonly int $conteoId,
        public readonly array $before,
        public readonly array $after,
        public readonly array $conteo,
        public readonly string $motivo,
        public readonly ?int $actorId,
        public readonly ?string $ip,
    ) {}
}
