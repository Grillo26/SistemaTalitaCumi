<?php

namespace App\Modules\Pagos\Events\Caja;

use Illuminate\Foundation\Events\Dispatchable;

/**
 * Caja abierta (08.03/RF-001, RF-016).
 */
final readonly class CajaAbierta
{
    use Dispatchable;

    public function __construct(
        public int $cajaId,
        public int $sucursalId,
        public string $fecha,
        public string $montoInicial,
        public int $actorId,
        public ?string $ip,
    ) {}
}
