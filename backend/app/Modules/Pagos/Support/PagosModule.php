<?php

namespace App\Modules\Pagos\Support;

/**
 * Constantes del módulo 08 — Pagos y caja (submódulos 08.01, 08.02 y 08.03).
 */
final class PagosModule
{
    public const MODULE_URL = '/pagos';

    public const AUDIT_MODULE = 'pagos';

    public const ENTITY_PAGO = 'pago';

    public const ENTITY_CAJA = 'caja';

    public const ENTITY_GASTO_CAJA = 'gasto_caja';

    public const ACTION_CREAR = 'CREAR';

    public const ACTION_ANULAR = 'ANULAR';

    public const MARCA_INICIALIZACION = 'pagos.registro';

    public const MARCA_CAJA = 'pagos.caja';

    public const MARCA_ANULACIONES = 'pagos.anulaciones';

    public const MARCA_PLAN_CUOTAS = 'pagos.plan_cuotas';

    public const LEYENDA_CONFIG_PREFIJO = 'comprobante.prefijo';

    public const LEYENDA_CONFIG_FORMATO = 'comprobante.formato';

    public const CONFIG_ZONA_HORARIA = 'zona_horaria';

    public const CONFIG_MONEDA = 'moneda';

    public const CONFIG_CAJA_UMBRAL = 'caja.diferencia_umbral';

    public const CONFIG_HORARIO_CIERRE = 'agenda.horario_cierre';

    public const CONFIG_LEYENDA = 'comprobante.leyenda_no_factura';
}
