<?php

return [
    /*
    | Máximo de filas de la exportación CSV del reporte 9.1. Por encima
    | responde 422 y no genera el archivo.
    */
    'export_max_rows' => (int) env('REPORTES_EXPORT_MAX_ROWS', 10000),

    /*
    | Máximo de días de un reporte por rango personalizado.
    */
    'max_rango_dias' => (int) env('REPORTES_MAX_RANGO_DIAS', 366),

    /*
    | 10.3 todavía no existe. Cuando habilite `pago.venta_material_id`, se
    | cambia esta bandera para que el concepto deje de mostrarse como no
    | disponible.
    */
    'ventas_materiales_habilitadas' => (bool) env('REPORTES_VENTAS_MATERIALES', false),

    'pdf' => [
        'papel' => env('REPORTES_PDF_PAPEL', 'a4'),
    ],

    /*
    | 09.2 — Alertas de próximo pago.
    | El máximo de filas se controla antes de generar el archivo.
    */
    'alertas' => [
        'export_max_rows' => (int) env('REPORTES_ALERTAS_EXPORT_MAX_ROWS', 10000),
    ],

    /*
    | 09.3 — Inscripciones vencidas y por vencer.
    */
    'vencimientos' => [
        'export_max_rows' => (int) env('REPORTES_VENCIMIENTOS_EXPORT_MAX_ROWS', 10000),
    ],

    /*
    | 09.4 — Reporte analítico por servicio, profesional y sucursal.
    */
    'analitica' => [
        'export_max_rows' => (int) env('REPORTES_ANALITICA_EXPORT_MAX_ROWS', 10000),
    ],

    /*
    | Conceptos del reporte. El orden define las filas de la tabla y del PDF.
    */
    'conceptos' => [
        'inscripcion_sala' => ['label' => 'Inscripciones a salas', 'orden' => 10],
        'paquete_sesiones' => ['label' => 'Paquetes de sesiones', 'orden' => 20],
        'atencion_entrevista' => ['label' => 'Entrevistas', 'orden' => 30],
        'atencion_diagnostico' => ['label' => 'Diagnósticos', 'orden' => 40],
        'venta_material' => ['label' => 'Ventas de materiales', 'orden' => 50],
    ],
];
