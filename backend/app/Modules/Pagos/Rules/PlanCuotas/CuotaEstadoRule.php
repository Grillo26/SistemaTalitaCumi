<?php

namespace App\Modules\Pagos\Rules\PlanCuotas;

use App\Modules\Pagos\Enums\EstadoCuota;
use Carbon\CarbonImmutable;

/**
 * Regla pura de estado de una cuota (08.05/RF-004, RF-005, RN-008).
 *
 * El estado persistido es base (`pendiente|parcial|pagada|anulada`). El
 * estado efectivo agrega `vencida` cuando corresponde; no hay job diario.
 */
final class CuotaEstadoRule
{
    public static function base(string $monto, string $montoPagado, bool $anulada = false): EstadoCuota
    {
        if ($anulada) {
            return EstadoCuota::ANULADA;
        }

        if (bccomp($montoPagado, $monto, 2) >= 0) {
            return EstadoCuota::PAGADA;
        }

        if (bccomp($montoPagado, '0', 2) > 0) {
            return EstadoCuota::PARCIAL;
        }

        return EstadoCuota::PENDIENTE;
    }

    public static function efectivo(EstadoCuota $base, string $fechaVencimiento, string $hoy): string
    {
        if ($base === EstadoCuota::ANULADA || $base === EstadoCuota::PAGADA) {
            return $base->value;
        }

        return $fechaVencimiento < $hoy ? 'vencida' : $base->value;
    }

    public static function label(string $estado): string
    {
        return match ($estado) {
            'vencida' => 'Vencida',
            'pendiente' => EstadoCuota::PENDIENTE->label(),
            'parcial' => EstadoCuota::PARCIAL->label(),
            'pagada' => EstadoCuota::PAGADA->label(),
            'anulada' => EstadoCuota::ANULADA->label(),
            default => $estado,
        };
    }

    public static function diasParaVencer(string $fechaVencimiento, string $hoy): int
    {
        $vencimiento = CarbonImmutable::parse($fechaVencimiento)->startOfDay();
        $actual = CarbonImmutable::parse($hoy)->startOfDay();

        return (int) $actual->diffInDays($vencimiento, false);
    }
}
