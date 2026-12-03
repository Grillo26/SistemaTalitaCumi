<?php

namespace App\Modules\Pagos\Contracts\Anulaciones;

use LogicException;

/**
 * Renderizador PDF del reporte de anulaciones.
 *
 * No existe un renderizador autorizado para reportes: el de 08.02 es para
 * comprobantes. Hasta que se autorice, el contrato está no disponible y la UI
 * no muestra botón PDF (08.04/RF-013, RNF-010).
 */
interface AnulacionReportePdfRendererContract
{
    public function disponible(): bool;

    /**
     * @param  array<string, mixed>  $reporte
     */
    public function render(array $reporte): string;
}
