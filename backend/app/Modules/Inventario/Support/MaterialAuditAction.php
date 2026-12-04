<?php

namespace App\Modules\Inventario\Support;

/**
 * Acciones auditadas del submódulo 10.2.
 */
final class MaterialAuditAction
{
    public const CREATE = 'CREAR';

    public const UPDATE = 'ACTUALIZAR';

    public const CHANGE_PRICE = 'CAMBIAR_PRECIO';

    public const ACTIVATE = 'ACTIVAR';

    public const DEACTIVATE = 'DESACTIVAR';

    public const ADJUST_STOCK = 'AJUSTAR_STOCK';
}
