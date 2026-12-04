<?php

namespace App\Modules\Reportes\Contracts\Vencimientos;

/**
 * View-model inmutable para la plantilla PDF del reporte 9.3.
 */
final readonly class VencimientoReporteViewModel
{
    /**
     * @param  array<string, mixed>  $contenido
     */
    public function __construct(
        public array $contenido,
        public string $titulo,
        public string $generadoEn,
        public string $usuario,
        public string $orientacion = 'landscape',
    ) {}
}
