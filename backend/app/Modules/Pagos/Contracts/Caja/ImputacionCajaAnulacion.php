<?php

namespace App\Modules\Pagos\Contracts\Caja;

use App\Modules\Pagos\Enums\EstadoCajaDia;

/**
 * Decisión de imputación de una anulación a una caja (08.04/RF-005, RF-006,
 * RN-005).
 *
 * La decide `CajaOperativaContract::resolverImputacionAnulacion()` dentro de
 * la transacción de la anulación, con las filas de caja bloqueadas. Si
 * `motivoBloqueo` no es null, la anulación no se ejecuta.
 */
final readonly class ImputacionCajaAnulacion
{
    public function __construct(
        public string $fechaImputacion,
        public bool $esAjuste,
        public ?int $cajaId,
        public EstadoCajaDia $estadoCaja,
        public ?string $motivoBloqueo = null,
        public ?string $accionSugerida = null,
    ) {}

    public function permite(): bool
    {
        return $this->motivoBloqueo === null;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'fecha_imputacion' => $this->fechaImputacion,
            'es_ajuste' => $this->esAjuste,
            'caja_id' => $this->cajaId,
            'caja_estado' => $this->estadoCaja->value,
            'caja_estado_label' => $this->estadoCaja->label(),
            'motivo_bloqueo' => $this->motivoBloqueo,
            'accion_sugerida' => $this->accionSugerida,
        ];
    }
}
