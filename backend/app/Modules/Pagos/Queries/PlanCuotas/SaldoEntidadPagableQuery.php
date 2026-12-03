<?php

namespace App\Modules\Pagos\Queries\PlanCuotas;

use App\Modules\Pagos\Contracts\PayableEntityContract;
use App\Modules\Pagos\Enums\TipoEntidadPago;
use App\Modules\Pagos\Models\Pago;
use App\Modules\Pagos\Support\PlanCuotas\SaldoEntidadPagable;

/**
 * Saldo actual de una entidad pagable (08.05/RF-001, RF-003, RN-002).
 *
 * Usa el contrato de 06/10.3; si el contrato está en stub responde 503 y no
 * se inventa un saldo. El pago a cuenta vigente se descuenta siempre.
 */
final class SaldoEntidadPagableQuery
{
    public function __construct(private readonly PayableEntityContract $entidades) {}

    public function __invoke(TipoEntidadPago $tipo, int $entidadId): SaldoEntidadPagable
    {
        $entidad = $this->entidades->resumen($tipo, $entidadId);

        $pagado = '0.00';

        $montos = Pago::query()
            ->vigentes()
            ->porEntidad($tipo, $entidadId)
            ->pluck('monto');

        foreach ($montos as $monto) {
            $pagado = bcadd($pagado, (string) $monto, 2);
        }

        $esperado = bcadd($entidad->montoEsperado, '0', 2);

        return new SaldoEntidadPagable(
            entidad: $entidad,
            montoEsperado: $esperado,
            pagadoVigente: $pagado,
            saldo: bcsub($esperado, $pagado, 2),
        );
    }
}
