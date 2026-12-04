<?php

namespace App\Modules\Inventario\Contracts;

/**
 * View-model inmutable para la plantilla PDF del catálogo de materiales.
 */
final readonly class MaterialReporteViewModel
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
