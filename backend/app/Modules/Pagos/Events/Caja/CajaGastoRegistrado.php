<?php

namespace App\Modules\Pagos\Events\Caja;

use Illuminate\Foundation\Events\Dispatchable;

/**
 * Gasto menor registrado (08.03/RF-005, RF-016).
 */
final readonly class CajaGastoRegistrado
{
    use Dispatchable;

    public function __construct(
        public int $gastoId,
        public int $cajaId,
        public int $sucursalId,
        public string $monto,
        public string $motivoCodigo,
        public int $actorId,
        public ?string $ip,
    ) {}
}
