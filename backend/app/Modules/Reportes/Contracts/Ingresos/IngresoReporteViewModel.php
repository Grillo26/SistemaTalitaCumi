<?php

namespace App\Modules\Reportes\Contracts\Ingresos;

/**
 * View-model inmutable para la plantilla PDF del reporte de ingresos.
 *
 * `contenido` es el mismo arreglo que devuelve la API, para que la pantalla y
 * el PDF no calculen cosas distintas.
 */
final readonly class IngresoReporteViewModel
{
    /**
     * @param  array<string, mixed>  $contenido
     */
    public function __construct(
        public array $contenido,
        public string $titulo,
        public string $generadoEn,
        public string $usuario,
        public string $orientacion = 'portrait',
    ) {}
}
