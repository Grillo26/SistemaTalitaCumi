<?php

namespace App\Modules\Inventario\Support;

/**
 * Constantes del módulo 10 — Inventario y ventas.
 *
 * El submódulo 10.1 (inventario general) usa este prefijo. Los submódulos
 * 10.2 y 10.3 agregarán sus propias rutas y permisos.
 */
final class InventarioModule
{
    public const MODULE_URL = '/inventario';

    public const MODULE_URL_GENERAL = self::MODULE_URL.'/general';

    public const MODULE_URL_MATERIALES = self::MODULE_URL.'/materiales';

    public const AUDIT_MODULE = 'inventario';

    public const ENTITY_ARTICULO = 'inventario_general';

    public const ENTITY_CATEGORIA = 'inventario_categoria';

    public const ENTITY_MATERIAL = 'material_didactico';

    public const ENTITY_MATERIAL_CATEGORIA = 'material_categoria';

    public const ENTITY_VENTA = 'venta_material';

    public const MODULE_URL_VENTAS = self::MODULE_URL.'/ventas';

    public const MARCA_INICIALIZACION = 'inventario.general';

    public const MARCA_MATERIALES = 'inventario.materiales';

    public const MARCA_VENTAS = 'inventario.ventas';

    public const CONFIG_NOMBRE_CENTRO = 'nombre_centro';

    public const CONFIG_DIRECCION_CENTRO = 'direccion_centro';

    public const CONFIG_TELEFONO_CENTRO = 'telefono_centro';
}
