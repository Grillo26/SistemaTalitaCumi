<?php

namespace App\Modules\Pagos\Support\Caja;

/**
 * Permisos del submódulo 08.03 (08.03/RF-015, RN-011).
 *
 * Se validan por permiso, nunca por nombre de rol.
 */
final class CajaPermission
{
    public const VIEW = 'caja.ver';

    public const OPEN = 'caja.abrir';

    public const CLOSE = 'caja.cerrar';

    public const REOPEN = 'caja.reabrir';

    public const GASTO_REGISTRAR = 'caja.gasto_registrar';

    public const GASTO_ANULAR = 'caja.gasto_anular';

    public const ACTA_REIMPRIMIR = 'caja.acta_reimprimir';

    public const EXPORT = 'caja.exportar';

    /**
     * @return list<string>
     */
    public static function all(): array
    {
        return [
            self::VIEW,
            self::OPEN,
            self::CLOSE,
            self::REOPEN,
            self::GASTO_REGISTRAR,
            self::GASTO_ANULAR,
            self::ACTA_REIMPRIMIR,
            self::EXPORT,
        ];
    }
}
