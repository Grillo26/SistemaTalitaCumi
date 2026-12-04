<?php

namespace App\Modules\Inventario\Contracts;

/**
 * View-model inmutable para la plantilla PDF del inventario general.
 */
final readonly class InventarioReporteViewModel
{
    /**
     * @param  array<string, mixed>  $contenido
     */
    public function __construct(
        public array $contenido,
        public string $titulo,
        public string $generadoEn,
        public string $usuario,
        public string $tipo = 'articulos',
        public string $orientacion = 'landscape',
    ) {}
}
