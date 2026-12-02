<?php

namespace App\Modules\Pagos\Support\Anulaciones;

/**
 * Saldo derivado de la entidad pagable antes de una anulación
 * (08.04/RF-004, RN-004).
 */
final readonly class SaldoEntidadPago
{
    public function __construct(
        public string $montoEsperado,
        public string $pagadoVigente,
        public string $saldo,
    ) {}
}
