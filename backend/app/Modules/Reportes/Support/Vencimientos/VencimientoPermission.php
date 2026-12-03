<?php

namespace App\Modules\Reportes\Support\Vencimientos;

/**
 * Permisos del submódulo 09.3.
 *
 * Recepción consulta los vencimientos de sus sucursales. Administración y
 * Superadmin además exportan el reporte.
 */
final class VencimientoPermission
{
    public const VER = 'reporte.vencimientos_ver';

    public const EXPORTAR = 'reporte.vencimientos_exportar';

    /**
     * @return list<string>
     */
    public static function all(): array
    {
        return [self::VER, self::EXPORTAR];
    }
}
