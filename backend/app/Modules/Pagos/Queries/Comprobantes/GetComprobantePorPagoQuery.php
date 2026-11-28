<?php

namespace App\Modules\Pagos\Queries\Comprobantes;

use App\Models\User;
use App\Modules\Organizacion\Contracts\UserBranchAccessContract;
use App\Modules\Pagos\Exceptions\Comprobantes\ComprobanteNotFoundException;
use App\Modules\Pagos\Models\Comprobante;
use App\Modules\Pagos\Models\Pago;
use Illuminate\Database\Eloquent\Collection;

/**
 * Comprobantes de un pago, para abrir el visor justo después de registrarlo
 * (08.02/RF-001, RF-005).
 */
final class GetComprobantePorPagoQuery
{
    public function __construct(private readonly UserBranchAccessContract $access) {}

    /**
     * @return Collection<int, Comprobante>
     */
    public function __invoke(int $pagoId, User $actor): Collection
    {
        $accesibles = $this->access->accesibles($actor->id);
        $pago = $accesibles === []
            ? null
            : Pago::query()->porSucursales($accesibles)->whereKey($pagoId)->first();

        if ($pago === null) {
            throw new ComprobanteNotFoundException;
        }

        return Comprobante::query()
            ->with(['pago', 'entregas'])
            ->where('pago_id', $pago->id)
            ->orderBy('id')
            ->get();
    }
}
