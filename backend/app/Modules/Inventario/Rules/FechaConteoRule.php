<?php

namespace App\Modules\Inventario\Rules;

use App\Modules\Inventario\Exceptions\FechaConteoInvalidaException;
use Carbon\Carbon;

/**
 * Validación de fechas de conteo (10.1/RF-004).
 *
 * No admite fechas futuras y exige que el nuevo conteo no sea anterior al
 * último registrado, para que la cantidad vigente siempre corresponda al
 * conteo más reciente.
 */
final class FechaConteoRule
{
    public static function assertValida(string $fecha, ?string $ultimoConteo = null): string
    {
        try {
            $fechaCarbon = Carbon::createFromFormat('Y-m-d', $fecha)->startOfDay();
        } catch (\Throwable) {
            throw new FechaConteoInvalidaException('La fecha del conteo no tiene un formato válido.');
        }

        if ($fechaCarbon->toDateString() !== $fecha) {
            throw new FechaConteoInvalidaException('La fecha del conteo no tiene un formato válido.');
        }

        if ($fechaCarbon->isAfter(Carbon::today())) {
            throw new FechaConteoInvalidaException('La fecha del conteo no puede ser futura.');
        }

        if ($ultimoConteo !== null && $fechaCarbon->toDateString() < $ultimoConteo) {
            throw new FechaConteoInvalidaException(
                'La fecha del conteo no puede ser anterior al último conteo registrado.',
            );
        }

        return $fechaCarbon->toDateString();
    }
}
