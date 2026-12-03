<?php

namespace App\Modules\Pagos\Queries\Anulaciones;

use App\Modules\Pagos\Contracts\PayableEntityContract;
use App\Modules\Pagos\Enums\EstadoPago;
use App\Modules\Pagos\Enums\TipoEntidadPago;
use App\Modules\Pagos\Exceptions\PagoEntidadNoEncontradaException;
use App\Modules\Pagos\Exceptions\PagoModuloNoDisponibleException;
use App\Modules\Pagos\Models\Pago;
use App\Modules\Pagos\Support\Anulaciones\SaldoEntidadPago;

/**
 * Saldo derivado de la entidad de un pago (08.04/RF-004, RN-004).
 *
 * Usa el monto esperado vivo de la entidad cuando `PayableEntityContract`
 * está disponible; si no (hoy el stub de 06/10.3 responde 503), usa el último
 * snapshot real `monto_esperado_snapshot` de los pagos de la entidad. Nunca
 * inventa un monto.
 */
final class SaldoEntidadPagoQuery
{
    public function __construct(private readonly PayableEntityContract $entidades) {}

    public function __invoke(Pago $pago): SaldoEntidadPago
    {
        [$tipo, $entidadId] = $this->entidad($pago);

        $montoEsperado = $this->montoEsperado($tipo, $entidadId, $pago);
        $pagadoVigente = $this->pagadoVigente($tipo, $entidadId);

        return new SaldoEntidadPago(
            montoEsperado: $montoEsperado,
            pagadoVigente: $pagadoVigente,
            saldo: bcsub($montoEsperado, $pagadoVigente, 2),
        );
    }

    /**
     * @return array{0: TipoEntidadPago, 1: int}
     */
    private function entidad(Pago $pago): array
    {
        foreach (TipoEntidadPago::cases() as $tipo) {
            $columna = $tipo->columna();

            if ($columna !== null && $pago->{$columna} !== null) {
                return [$tipo, (int) $pago->{$columna}];
            }
        }

        throw new \LogicException('El pago no tiene una entidad pagable asociada.');
    }

    private function montoEsperado(TipoEntidadPago $tipo, int $entidadId, Pago $pago): string
    {
        if ($this->entidades->disponible()) {
            try {
                return bcadd($this->entidades->resumen($tipo, $entidadId)->montoEsperado, '0', 2);
            } catch (PagoModuloNoDisponibleException|PagoEntidadNoEncontradaException) {
                // Si la entidad no responde, se usa el snapshot real del pago.
            }
        }

        $snapshot = Pago::query()
            ->porEntidad($tipo, $entidadId)
            ->orderByDesc('pago.id')
            ->value('monto_esperado_snapshot');

        if ($snapshot === null) {
            return bcadd((string) $pago->monto_esperado_snapshot, '0', 2);
        }

        return bcadd((string) $snapshot, '0', 2);
    }

    private function pagadoVigente(TipoEntidadPago $tipo, int $entidadId): string
    {
        $total = '0.00';

        $montos = Pago::query()
            ->vigentes()
            ->porEntidad($tipo, $entidadId)
            ->pluck('monto');

        foreach ($montos as $monto) {
            $total = bcadd($total, (string) $monto, 2);
        }

        return $total;
    }
}
