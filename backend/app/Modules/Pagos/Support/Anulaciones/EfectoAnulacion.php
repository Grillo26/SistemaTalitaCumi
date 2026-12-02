<?php

namespace App\Modules\Pagos\Support\Anulaciones;

use App\Modules\Pagos\Contracts\Caja\ImputacionCajaAnulacion;

/**
 * Efecto calculado de una anulación (08.04/RF-004, RF-016, RN-004).
 *
 * La misma regla pura alimenta la vista previa y la Action. El hash solo
 * existe cuando la anulación es ejecutable.
 */
final readonly class EfectoAnulacion
{
    public function __construct(
        public string $saldoAntes,
        public string $saldoDespues,
        public string $monto,
        public string $medioPago,
        public string $fechaPago,
        public ImputacionCajaAnulacion $imputacion,
        public ?EfectoAnulacionBloqueo $bloqueo,
        public string $montoEsperado,
        public string $pagadoVigente,
        public ?string $hash,
    ) {}

    public function permite(): bool
    {
        return $this->bloqueo === null;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'saldo_antes' => $this->saldoAntes,
            'saldo_despues' => $this->saldoDespues,
            'monto_esperado' => $this->montoEsperado,
            'pagado_vigente' => $this->pagadoVigente,
            'monto' => $this->monto,
            'medio_pago' => $this->medioPago,
            'fecha_pago' => $this->fechaPago,
            'fecha_imputacion' => $this->imputacion->fechaImputacion,
            'es_ajuste' => $this->imputacion->esAjuste,
            'caja_id' => $this->imputacion->cajaId,
            'caja_estado' => $this->imputacion->estadoCaja->value,
            'caja_estado_label' => $this->imputacion->estadoCaja->label(),
            'bloqueo' => $this->bloqueo?->toArray(),
            'efecto_hash' => $this->hash,
        ];
    }
}
