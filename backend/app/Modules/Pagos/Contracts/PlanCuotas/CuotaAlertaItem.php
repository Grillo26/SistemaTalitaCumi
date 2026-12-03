<?php

namespace App\Modules\Pagos\Contracts\PlanCuotas;

/**
 * Alerta de cuota para el panel de 9.2.
 *
 * `estado` es derivado (`por_vencer|vencida`); no se persiste.
 */
final readonly class CuotaAlertaItem
{
    public function __construct(
        public int $cuotaId,
        public int $planId,
        public int $sucursalId,
        public int $pacienteId,
        public string $pacienteNombre,
        public ?string $pacienteCodigo,
        public int $tutorId,
        public string $tutorNombre,
        public string $entidadReferencia,
        public int $numero,
        public string $monto,
        public string $montoPagado,
        public string $saldo,
        public string $fechaVencimiento,
        public int $diasParaVencer,
        public string $estado,
        public ?string $tipoEntidad = null,
        public ?int $entidadId = null,
    ) {}
}
