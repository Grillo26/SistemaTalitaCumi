<?php

namespace App\Modules\Pagos\Events\Caja;

use Illuminate\Foundation\Events\Dispatchable;

/**
 * Caja cerrada y cierre inmutable creado (08.03/RF-008, RF-009, RF-016).
 */
final readonly class CajaCerrada
{
    use Dispatchable;

    public function __construct(
        public int $cierreId,
        public int $cajaId,
        public int $sucursalId,
        public string $fecha,
        public int $version,
        public string $diferencia,
        public int $actorId,
        public ?string $ip,
        public bool $critico,
    ) {}
}
