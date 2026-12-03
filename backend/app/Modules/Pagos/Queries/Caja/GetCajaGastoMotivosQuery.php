<?php

namespace App\Modules\Pagos\Queries\Caja;

use App\Modules\Pagos\Models\CajaGastoMotivo;
use App\Modules\Pagos\Support\Caja\CajaPresenter;

/**
 * [08.03/RF-005, RNF-011] Catálogo activo de motivos de gastos menores.
 */
final class GetCajaGastoMotivosQuery
{
    /**
     * @return list<array<string, mixed>>
     */
    public function __invoke(): array
    {
        return CajaGastoMotivo::query()
            ->activos()
            ->get()
            ->map(static fn (CajaGastoMotivo $motivo): array => CajaPresenter::motivo($motivo))
            ->values()
            ->all();
    }
}
