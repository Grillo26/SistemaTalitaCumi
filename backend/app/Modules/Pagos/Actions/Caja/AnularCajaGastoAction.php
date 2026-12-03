<?php

namespace App\Modules\Pagos\Actions\Caja;

use App\Models\User;
use App\Modules\Organizacion\Contracts\UserBranchAccessContract;
use App\Modules\Pagos\Enums\EstadoGastoCaja;
use App\Modules\Pagos\Events\Caja\CajaGastoAnulado;
use App\Modules\Pagos\Exceptions\Caja\CajaGastoNotFoundException;
use App\Modules\Pagos\Exceptions\Caja\CajaGastoYaAnuladoException;
use App\Modules\Pagos\Models\Caja;
use App\Modules\Pagos\Models\CajaGasto;
use App\Modules\Pagos\Rules\Caja\CajaEstadoDiaRule;
use App\Modules\Pagos\Rules\Caja\GastoMotivoRule;
use Illuminate\Support\Facades\DB;

/**
 * [08.03/RF-005, RN-004]
 *
 * Los gastos no se editan ni se borran: se anulan con motivo y solo mientras
 * la caja está abierta. El cierre anterior conserva su snapshot.
 */
final class AnularCajaGastoAction
{
    public function __construct(private readonly UserBranchAccessContract $access) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function __invoke(int $gastoId, array $data, User $actor, ?string $ip = null): CajaGasto
    {
        $motivo = GastoMotivoRule::normalizarMotivoAnulacion($data['motivo_anulacion'] ?? null);

        return DB::transaction(function () use ($gastoId, $motivo, $actor, $ip): CajaGasto {
            $gasto = CajaGasto::query()->whereKey($gastoId)->lockForUpdate()->first();

            if ($gasto === null) {
                throw new CajaGastoNotFoundException;
            }

            $caja = Caja::query()->whereKey($gasto->caja_id)->lockForUpdate()->first();

            if ($caja === null || ! $this->access->puedeAcceder($actor->id, (int) $caja->sucursal_id)) {
                throw new CajaGastoNotFoundException;
            }

            if ($gasto->estado === EstadoGastoCaja::ANULADO) {
                throw new CajaGastoYaAnuladoException;
            }

            CajaEstadoDiaRule::assertAbierta($caja);

            $gasto->forceFill([
                'estado' => EstadoGastoCaja::ANULADO->value,
                'anulado_por' => $actor->id,
                'anulado_en' => now(),
                'motivo_anulacion' => $motivo,
            ])->save();

            event(new CajaGastoAnulado(
                gastoId: (int) $gasto->id,
                cajaId: (int) $caja->id,
                sucursalId: (int) $caja->sucursal_id,
                monto: (string) $gasto->monto,
                motivoAnulacion: $motivo,
                actorId: (int) $actor->id,
                ip: $ip,
            ));

            return $gasto->refresh();
        });
    }
}
