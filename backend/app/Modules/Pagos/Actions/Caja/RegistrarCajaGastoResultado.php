<?php

namespace App\Modules\Pagos\Actions\Caja;

use App\Modules\Pagos\Models\CajaGasto;

/**
 * Resultado idempotente del registro de un gasto de caja (08.03/RT-001).
 */
final readonly class RegistrarCajaGastoResultado
{
    public function __construct(
        public CajaGasto $gasto,
        public bool $replay,
    ) {}
}
