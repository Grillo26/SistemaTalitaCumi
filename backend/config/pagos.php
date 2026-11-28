<?php

return [
    /*
    | Máximo de filas por exportación CSV (08.01/RNF-010). Por encima responde 422.
    */
    'export_max_rows' => (int) env('PAGOS_EXPORT_MAX_ROWS', 10000),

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
