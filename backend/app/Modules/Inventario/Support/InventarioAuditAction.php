<?php

namespace App\Modules\Inventario\Support;

/**
 * Acciones auditadas propias del módulo 10.1.
 */
final class InventarioAuditAction
{
    public const CREATE = 'CREAR';

    public const UPDATE = 'ACTUALIZAR';

    public const REGISTER_COUNT = 'REGISTRAR_CONTEO';

    public const DEACTIVATE = 'BAJA';

    public const ACTIVATE = 'ACTIVAR';

    public const CHANGE_STATUS_OFF = 'DESACTIVAR';
}
