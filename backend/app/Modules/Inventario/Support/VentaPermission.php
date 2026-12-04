<?php

namespace App\Modules\Inventario\Support;

/**
 * Códigos de permiso del submódulo 10.3 — Venta de materiales.
 *
 * Recepción registra ventas; Administración consulta y anula; Superadmin todo.
 */
final class VentaPermission
{
    public const VIEW = 'venta.ver';

    public const CREATE = 'venta.crear';

    public const ANNUL = 'venta.anular';

    public const EXPORT = 'venta.exportar';

    /**
     * @return list<string>
     */
    public static function all(): array
    {
        return [
            self::VIEW,
            self::CREATE,
            self::ANNUL,
            self::EXPORT,
        ];
    }
}
