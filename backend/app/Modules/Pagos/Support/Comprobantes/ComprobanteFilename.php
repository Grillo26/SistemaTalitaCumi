<?php

namespace App\Modules\Pagos\Support\Comprobantes;

use App\Modules\Pagos\Models\Comprobante;

/**
 * Nombre de archivo sin datos personales (08.02/RT-004).
 */
final class ComprobanteFilename
{
    public static function para(Comprobante $comprobante): string
    {
        $numero = preg_replace('/[^A-Za-z0-9_-]/', '-', $comprobante->numero_visible) ?: (string) $comprobante->id;
        $prefijo = $comprobante->tipo->value === 'anulacion' ? 'comprobante-anulacion' : 'comprobante';

        return $prefijo.'-'.$numero.'.pdf';
    }
}
