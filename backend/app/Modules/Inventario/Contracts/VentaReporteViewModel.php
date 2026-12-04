<?php

namespace App\Modules\Inventario\Contracts;

/**
 * View-model puro del reporte de ventas, sin consultar datos vivos.
 */
final readonly class VentaReporteViewModel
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
