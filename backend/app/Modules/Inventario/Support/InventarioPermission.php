<?php

namespace App\Modules\Inventario\Support;

/**
 * Códigos de permiso del submódulo 10.1.
 *
 * La aplicación decide por permiso, nunca por nombre de rol. La matriz
 * inicial es la única capa que nombra roles.
 */
final class InventarioPermission
{
    public const VIEW = 'inventario.ver';

    public const CREATE = 'inventario.crear';

    public const UPDATE = 'inventario.editar';

    public const REGISTER_COUNT = 'inventario.registrar_conteo';

    public const DEACTIVATE = 'inventario.dar_baja';

    public const EXPORT = 'inventario.exportar';

    public const CATEGORY_ADMIN = 'inventario_categoria.administrar';

    /**
     * @return list<string>
     */
    public static function all(): array
    {
        return [
            self::VIEW,
            self::CREATE,
            self::UPDATE,
            self::REGISTER_COUNT,
            self::DEACTIVATE,
            self::EXPORT,
            self::CATEGORY_ADMIN,
        ];
    }
}
