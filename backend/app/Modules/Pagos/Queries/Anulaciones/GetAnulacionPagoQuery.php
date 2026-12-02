<?php

namespace App\Modules\Pagos\Queries\Anulaciones;

use App\Models\User;
use App\Modules\Organizacion\Contracts\UserBranchAccessContract;
use App\Modules\Pagos\Enums\EstadoPago;
use App\Modules\Pagos\Exceptions\PagoNotFoundException;
use App\Modules\Pagos\Models\MotivoAnulacion;
use App\Modules\Pagos\Models\Pago;
use App\Modules\Pagos\Models\PagoAnulacion;
use App\Modules\Pagos\Support\Anulaciones\AnulacionPermission;
use App\Modules\Pagos\Support\Anulaciones\AnulacionSettings;
use Illuminate\Database\Eloquent\Builder;

/**
 * [08.04/RF-016, RT-001] Vista previa y detalle de la anulación de un pago.
 *
 * No escribe. La vista previa usa la misma regla pura que la Action. El
 * efecto solo se calcula para quien puede anular; los datos de una anulación
 * existente solo se devuelven con `anulacion.ver`.
 */
final class GetAnulacionPagoQuery
{
    public function __construct(
        private readonly UserBranchAccessContract $access,
        private readonly AnulacionSettings $settings,
        private readonly CalcularEfectoAnulacion $efecto,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function __invoke(int $pagoId, User $actor): array
    {
        $accesibles = $this->access->accesibles($actor->id);

        if ($accesibles === []) {
            throw new PagoNotFoundException;
        }

        $pago = $this->conCaja()
            ->porSucursales($accesibles)
            ->whereKey($pagoId)
            ->first();

        if ($pago === null) {
            throw new PagoNotFoundException;
        }

        $anulacion = PagoAnulacion::query()
            ->where('pago_anulacion.pago_id', $pago->id)
            ->with(['pago', 'comprobanteAnulacion'])
            ->first();

        $grupo = Pago::query()
            ->where('pago.grupo_pago_id', $pago->grupo_pago_id)
            ->orderBy('pago.id')
            ->get();

        $puedeAnular = $actor->can(AnulacionPermission::ANNUL)
            && $pago->estado === EstadoPago::VIGENTE;

        $efecto = null;
        $motivos = collect();

        if ($puedeAnular) {
            $efecto = ($this->efecto)($pago, $this->settings->hoy(), false);
            $motivos = MotivoAnulacion::query()->activos()->ordenados()->get();
        }

        return [
            'pago' => $pago,
            'anulacion' => $anulacion,
            'anulacion_visible' => $anulacion !== null && $actor->can(AnulacionPermission::VIEW),
            'grupo' => $grupo,
            'efecto' => $efecto,
            'motivos' => $motivos,
            'puede_anular' => $puedeAnular,
        ];
    }

    private function conCaja(): Builder
    {
        return Pago::query()
            ->leftJoin('caja', function ($join): void {
                $join->on('caja.sucursal_id', '=', 'pago.sucursal_id')
                    ->on('caja.fecha', '=', 'pago.fecha_pago');
            })
            ->select(['pago.*', 'caja.id as caja_id', 'caja.estado as caja_estado']);
    }
}
