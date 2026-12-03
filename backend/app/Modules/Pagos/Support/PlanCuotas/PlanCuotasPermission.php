<?php

namespace App\Modules\Pagos\Support\PlanCuotas;

/**
 * Permisos del submódulo 08.05.
 *
 * Recepción consulta y registra pagos (con `pago.registrar`); Administración
 * crea, edita, anula y exporta. El código decide por permiso, no por rol.
 */
final class PlanCuotasPermission
{
    public const VIEW = 'plan_cuotas.ver';

    public const CREATE = 'plan_cuotas.crear';

    public const EDIT = 'plan_cuotas.editar';

    public const ANNUL = 'plan_cuotas.anular';

    public const QUOTA_ANNUL = 'cuota.anular';

    public const EXPORT = 'plan_cuotas.exportar';

    /**
     * @return list<string>
     */
    public static function all(): array
    {
        return [
            self::VIEW,
            self::CREATE,
            self::EDIT,
            self::ANNUL,
            self::QUOTA_ANNUL,
            self::EXPORT,
        ];
    }
}
