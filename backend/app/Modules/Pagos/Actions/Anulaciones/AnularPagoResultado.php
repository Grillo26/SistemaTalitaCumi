<?php

namespace App\Modules\Pagos\Actions\Anulaciones;

use App\Modules\Pagos\Models\Comprobante;
use App\Modules\Pagos\Models\Pago;
use App\Modules\Pagos\Models\PagoAnulacion;
use App\Modules\Pagos\Support\Anulaciones\EfectoAnulacion;
use Illuminate\Support\Collection;

/**
 * Resultado de una anulación exitosa (08.04/RF-001, RF-007).
 */
final readonly class AnularPagoResultado
{
    /**
     * @param  Collection<int, Pago>  $grupo
     */
    public function __construct(
        public Pago $pago,
        public PagoAnulacion $anulacion,
        public Comprobante $comprobante,
        public EfectoAnulacion $efecto,
        public Collection $grupo,
    ) {}
}
