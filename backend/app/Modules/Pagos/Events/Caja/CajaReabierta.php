<?php

namespace App\Modules\Pagos\Events\Caja;

use Illuminate\Foundation\Events\Dispatchable;

/**
 * Caja reabierta con autorización y motivo (08.03/RF-011, RN-008).
 */
final readonly class CajaReabierta
{
    use Dispatchable;

    public function __construct(
        public int $cajaId,
        public int $sucursalId,
        public string $fecha,
        public string $motivo,
        public int $actorId,
        public ?string $ip,
    ) {}
}
