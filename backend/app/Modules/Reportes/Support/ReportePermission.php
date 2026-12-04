<?php

namespace App\Modules\Reportes\Support;

use App\Models\User;
use App\Modules\Reportes\Exceptions\TipoReporteNoPermitidoException;

/**
 * Permisos del submódulo 09.1.
 *
 * Recepción ve el diario de sus sucursales. Administración y Superadmin
 * acceden a semanal, rango y consolidado.
 */
final class ReportePermission
{
    public const VER = 'reporte.ver';

    public const VER_SEMANAL = 'reporte.ver_semanal';

    public const VER_RANGO = 'reporte.ver_rango';

    public const VER_CONSOLIDADO = 'reporte.ver_consolidado';

    public const EXPORT = 'reporte.exportar';

    /**
     * @return list<string>
     */
    public static function all(): array
    {
        return [
            self::VER,
            self::VER_SEMANAL,
            self::VER_RANGO,
            self::VER_CONSOLIDADO,
            self::EXPORT,
        ];
    }

    public static function paraTipo(string $tipo): string
    {
        return match ($tipo) {
            'diario' => self::VER,
            'semanal' => self::VER_SEMANAL,
            'rango' => self::VER_RANGO,
            default => self::VER,
        };
    }

    public static function assertTipo(User $actor, string $tipo): void
    {
        $permiso = self::paraTipo($tipo);

        if (! $actor->can($permiso)) {
            throw new TipoReporteNoPermitidoException($tipo);
        }
    }
}
