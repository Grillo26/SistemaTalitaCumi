<?php

namespace App\Modules\Inventario\Support;

/**
 * Códigos de permiso del submódulo 10.2 — Catálogo de materiales.
 *
 * La aplicación decide por permiso, nunca por nombre de rol.
 */
final class MaterialPermission
{
    public const VIEW = 'material.ver';

    public const CREATE = 'material.crear';

    public const UPDATE = 'material.editar';

    public const CHANGE_PRICE = 'material.cambiar_precio';

    public const ADJUST_STOCK = 'material.ajustar_stock';

    public const CHANGE_STATUS = 'material.cambiar_estado';

    public const EXPORT = 'material.exportar';

    public const CATEGORY_ADMIN = 'material_categoria.administrar';

    /**
     * @return list<string>
     */
    public static function all(): array
    {
        return [
            self::VIEW,
            self::CREATE,
            self::UPDATE,
            self::CHANGE_PRICE,
            self::ADJUST_STOCK,
            self::CHANGE_STATUS,
            self::EXPORT,
            self::CATEGORY_ADMIN,
        ];
    }
}
