<?php

namespace App\Modules\Reportes\Support\Alertas;

/**
 * Permisos del submódulo 09.2.
 *
 * Recepción consulta y atiende. Administración y Superadmin además revierten,
 * exportan y configuran la ventana y el mensaje.
 */
final class AlertaPermission
{
    public const VER = 'reporte.alertas_ver';

    public const ATENDER = 'reporte.alertas_atender';

    public const REVERTIR = 'reporte.alertas_revertir';

    public const EXPORTAR = 'reporte.alertas_exportar';

    public const CONFIGURAR = 'reporte.alertas_configurar';

    /**
     * @return list<string>
     */
    public static function all(): array
    {
        return [
            self::VER,
            self::ATENDER,
            self::REVERTIR,
            self::EXPORTAR,
            self::CONFIGURAR,
        ];
    }
}
