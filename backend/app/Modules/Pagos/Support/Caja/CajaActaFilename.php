<?php

namespace App\Modules\Pagos\Support\Caja;

use App\Modules\Pagos\Models\CajaCierre;

/**
 * Nombre estable del acta (08.03/RF-009).
 */
final class CajaActaFilename
{
    public static function para(CajaCierre $cierre): string
    {
        $codigo = (string) ($cierre->contenido['sucursal']['codigo'] ?? $cierre->sucursal_id);
        $codigo = preg_replace('/[^A-Za-z0-9_-]/', '', $codigo) ?: (string) $cierre->sucursal_id;

        return sprintf(
            'acta-caja-%s-%s-v%d.pdf',
            $codigo,
            $cierre->fecha->toDateString(),
            (int) $cierre->version,
        );
    }

    public static function csv(CajaCierre $cierre): string
    {
        return str_replace('.pdf', '.csv', self::para($cierre));
    }
}
