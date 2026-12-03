<?php

namespace App\Modules\Reportes\Support;

/**
 * Constantes del módulo 09 — Reportes y alertas.
 *
 * 9.1 Ingresos diarios y semanales reutiliza este prefijo. Los submódulos
 * posteriores agregan sus propias rutas y permisos.
 */
final class ReportesModule
{
    public const MODULE_URL = '/reportes';

    public const AUDIT_MODULE = 'reportes';

    public const ENTITY_INGRESOS = 'reporte_ingresos';

    public const MARCA_INGRESOS = 'reportes.ingresos';

    public const ENTITY_ALERTAS = 'alerta_proximo_pago';

    public const MARCA_ALERTAS = 'reportes.alertas';

    public const ENTITY_VENCIMIENTOS = 'reporte_vencimientos';

    public const MARCA_VENCIMIENTOS = 'reportes.vencimientos';

    public const ENTITY_ANALITICA = 'reporte_analitica';

    public const MARCA_ANALITICA = 'reportes.analitica';

    public const CONFIG_ZONA_HORARIA = 'zona_horaria';

    public const CONFIG_MONEDA = 'moneda';

    public const CONFIG_NOMBRE_CENTRO = 'nombre_centro';

    public const CONFIG_DIRECCION_CENTRO = 'direccion_centro';

    public const CONFIG_TELEFONO_CENTRO = 'telefono_centro';
}
