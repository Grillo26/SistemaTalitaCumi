<?php

namespace App\Modules\Reportes\Contracts\Alertas;

/**
 * View-model inmutable para la plantilla PDF del panel 9.2.
 */
final readonly class AlertaReporteViewModel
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
