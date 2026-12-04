<?php

return [
    /*
    | Máximo de filas de una exportación del inventario general. Por encima
    | responde 422 y no genera el archivo.
    */
    'export_max_rows' => (int) env('INVENTARIO_EXPORT_MAX_ROWS', 10000),

    'pdf' => [
        'papel' => env('INVENTARIO_PDF_PAPEL', 'a4'),
    ],
];
