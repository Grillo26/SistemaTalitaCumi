<?php

namespace App\Modules\Pagos\Support;

/**
 * Permisos del submódulo 08.02.
 */
final class ComprobantePermission
{
    public const VIEW = 'comprobante.ver';

    public const REPRINT = 'comprobante.reimprimir';

    public const LIST = 'comprobante.listar';

    public const EXPORT_LOTE = 'comprobante.exportar_lote';

    /**
     * @return list<string>
     */
    public static function all(): array
    {
        return [
            self::VIEW,
            self::REPRINT,
            self::LIST,
            self::EXPORT_LOTE,
        ];
    }
}
