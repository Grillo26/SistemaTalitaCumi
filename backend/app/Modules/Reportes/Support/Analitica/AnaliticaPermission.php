<?php

namespace App\Modules\Reportes\Support\Analitica;

/**
 * Permisos del submódulo 09.4.
 *
 * Recepción no accede a los reportes analíticos. Administración y Superadmin
 * consultan y exportan según su alcance de sucursales.
 */
final class AnaliticaPermission
{
    public const VER = 'reporte.analitica_ver';

    public const EXPORTAR = 'reporte.analitica_exportar';

    /**
     * @return list<string>
     */
    public static function all(): array
    {
        return [self::VER, self::EXPORTAR];
    }
}
