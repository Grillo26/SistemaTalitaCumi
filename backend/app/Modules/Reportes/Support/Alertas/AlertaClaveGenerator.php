<?php

namespace App\Modules\Reportes\Support\Alertas;

use App\Modules\Reportes\Enums\EstadoAlertaProximoPago;

/**
 * Clave determinística de una alerta (09.2/RN-006, RF-008).
 *
 * La atención se guarda contra esta huella. Si cambia el vencimiento, el
 * estado o —solo en alertas de saldo puro— el saldo, la alerta vuelve a
 * aparecer. Para una entidad con vencimiento próximo el saldo no forma parte
 * de la clave, porque el aviso principal es la renovación.
 */
final class AlertaClaveGenerator
{
    public function entidad(
        string $tipoEntidad,
        int $entidadId,
        int $sucursalId,
        string $fechaReferencia,
        string $estado,
        ?string $saldo = null,
    ): string {
        $partes = [
            'entidad',
            $tipoEntidad,
            (string) $entidadId,
            (string) $sucursalId,
            $fechaReferencia,
            $estado,
        ];

        if ($estado === EstadoAlertaProximoPago::SALDO_PENDIENTE->value) {
            $partes[] = $this->centavos($saldo);
        }

        return hash('sha256', implode('|', $partes));
    }

    public function cuota(
        int $cuotaId,
        int $sucursalId,
        string $fechaReferencia,
        string $estado,
    ): string {
        return hash('sha256', implode('|', [
            'cuota',
            (string) $cuotaId,
            (string) $sucursalId,
            $fechaReferencia,
            $estado,
        ]));
    }

    private function centavos(?string $saldo): string
    {
        $normalizado = bcadd((string) $saldo, '0', 2);

        return str_replace('.', '', $normalizado);
    }
}
