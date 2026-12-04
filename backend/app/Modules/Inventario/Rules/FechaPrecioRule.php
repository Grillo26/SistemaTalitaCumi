<?php

namespace App\Modules\Inventario\Rules;

use App\Modules\Inventario\Exceptions\FechaPrecioInvalidaException;
use Carbon\Carbon;

/**
 * Fecha de vigencia del precio (10.2/RF-004, CU-02).
 */
final class FechaPrecioRule
{
    public static function assertValida(string $fecha): string
    {
        try {
            $fechaCarbon = Carbon::createFromFormat('Y-m-d', $fecha)->startOfDay();
        } catch (\Throwable) {
            throw new FechaPrecioInvalidaException('La fecha de vigencia no tiene un formato válido.');
        }

        if ($fechaCarbon->toDateString() !== $fecha) {
            throw new FechaPrecioInvalidaException('La fecha de vigencia no tiene un formato válido.');
        }

        if ($fechaCarbon->isAfter(Carbon::today())) {
            throw new FechaPrecioInvalidaException('La fecha de vigencia no puede ser futura.');
        }

        return $fechaCarbon->toDateString();
    }
}
