<?php

namespace App\Modules\Pagos\Support\Anulaciones;

/**
 * Permisos del submódulo 08.04.
 *
 * `pago.anular` es la acción de escritura; `anulacion.ver` y
 * `anulacion.exportar` cubren el listado y el reporte. El código decide por
 * permiso, nunca por nombre de rol (08.04/RF-015, RN-003).
 */
final class AnulacionPermission
{
    public const ANNUL = 'pago.anular';

    public const VIEW = 'anulacion.ver';

    public const EXPORT = 'anulacion.exportar';

    /**
     * @return list<string>
     */
    public static function all(): array
    {
        return [
            self::ANNUL,
            self::VIEW,
            self::EXPORT,
        ];
    }
}
