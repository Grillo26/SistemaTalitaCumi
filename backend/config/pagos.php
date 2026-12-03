<?php

return [
    /*
    | Máximo de filas por exportación CSV (08.01/RNF-010). Por encima responde 422.
    */
    'export_max_rows' => (int) env('PAGOS_EXPORT_MAX_ROWS', 10000),

    /*
    | Plan de cuotas (08.05/RNF-011). La ventana de alertas reutiliza
    | `dias_alerta_vencimiento` de 01.03.
    */
    'plan_cuotas_max' => (int) env('PAGOS_PLAN_CUOTAS_MAX', 12),

    /*
    | Comprobante imprimible (08.02).
    */
    'comprobante' => [
        'papel_default' => env('PAGOS_COMPROBANTE_PAPEL', 'a5'),
        'papel_termico_alto_mm' => (int) env('PAGOS_COMPROBANTE_TERMICO_ALTO_MM', 200),
        'lote_max' => (int) env('PAGOS_COMPROBANTE_LOTE_MAX', 100),
        'mostrar_firma' => (bool) env('PAGOS_COMPROBANTE_MOSTRAR_FIRMA', false),
    ],
];
