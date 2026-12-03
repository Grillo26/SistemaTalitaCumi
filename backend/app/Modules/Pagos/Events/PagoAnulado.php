<?php

namespace App\Modules\Pagos\Events;

/**
 * Evento de dominio: un pago quedó anulado (08.04/RF-009, RN-011).
 *
 * Lleva solo ids, importes, motivo, saldos y caja de imputación. No incluye
 * nombres de pacientes ni observaciones libres en los snapshots.
 */
final readonly class PagoAnulado
{
    /**
     * @param  array<string, mixed>  $anteriores
     * @param  array<string, mixed>  $nuevos
     */
    public function __construct(
        public int $pagoId,
        public int $anulacionId,
        public int $sucursalId,
        public int $pacienteId,
        public string $numeroCorrelativo,
        public string $monto,
        public string $medioPago,
        public string $motivoCodigo,
        public string $motivoNombre,
        public ?string $observaciones,
        public string $saldoAntes,
        public string $saldoDespues,
        public string $fechaPago,
        public string $fechaImputacion,
        public bool $esAjuste,
        public ?int $cajaId,
        public string $cajaEstado,
        public string $grupoPagoId,
        public array $anteriores,
        public array $nuevos,
        public int $actorId,
        public ?string $ip = null,
        public ?string $anuladoEn = null,
    ) {}
}
