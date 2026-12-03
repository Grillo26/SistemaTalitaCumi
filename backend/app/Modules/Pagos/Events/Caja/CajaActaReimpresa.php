<?php

namespace App\Modules\Pagos\Events\Caja;

use Illuminate\Foundation\Events\Dispatchable;

/**
 * Reimpresión auditada del acta (08.03/RF-013).
 */
final readonly class CajaActaReimpresa
{
    use Dispatchable;

    public function __construct(
        public int $cierreId,
        public int $sucursalId,
        public int $version,
        public int $actorId,
        public ?string $ip,
    ) {}
}
