<?php

namespace App\Modules\Reportes\Contracts\Analitica;

/**
 * View-model inmutable para la plantilla PDF de 9.4.
 */
final readonly class AnaliticaReporteViewModel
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
