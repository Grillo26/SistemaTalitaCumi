<?php

namespace App\Modules\Pagos\Events\Caja;

use Illuminate\Foundation\Events\Dispatchable;

/**
 * Gasto menor anulado con motivo (08.03/RN-004).
 */
final readonly class CajaGastoAnulado
{
    use Dispatchable;

    public function __construct(
        public int $gastoId,
        public int $cajaId,
        public int $sucursalId,
        public string $monto,
        public string $motivoAnulacion,
        public int $actorId,
        public ?string $ip,
    ) {}
}
