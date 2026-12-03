<?php

namespace App\Modules\Pagos\Contracts;

/**
 * Pagos vigentes de un día y sucursal, separados por medio (08.01/RF-012).
 *
 * Solo cuenta pagos `vigente` (RN-011). La caja de 08.03 no usa este
 * contrato: necesita el bruto y los anulados por medio y usa
 * `CajaTotalesQuery`. Este resumen queda para consumidores que solo
 * necesitan lo vigente.
 */
interface PagosDelDiaContract
{
    public function resumen(int $sucursalId, string $fecha): PagosDelDiaResumen;
}
