<?php

namespace App\Modules\Pagos\Actions\Caja;

use App\Models\User;
use App\Modules\Organizacion\Contracts\UserBranchAccessContract;
use App\Modules\Pagos\Enums\EstadoCaja;
use App\Modules\Pagos\Events\Caja\CajaReabierta;
use App\Modules\Pagos\Exceptions\Caja\CajaNotFoundException;
use App\Modules\Pagos\Exceptions\Caja\CajaYaAbiertaException;
use App\Modules\Pagos\Models\Caja;
use App\Modules\Pagos\Rules\Caja\CajaCierreRule;
use App\Modules\Pagos\Rules\Caja\GastoMotivoRule;
use Illuminate\Support\Facades\DB;

/**
 * [08.03/RF-011, RN-008, CA-008]
 *
 * Reabre la MISMA caja. No toca los cierres: el anterior queda conservado y
 * el próximo cierre lo marcará como reemplazado.
 */
final class ReabrirCajaAction
{
    public function __construct(private readonly UserBranchAccessContract $access) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function __invoke(array $data, User $actor, ?string $ip = null): Caja
    {
        $sucursalId = (int) $data['sucursal_id'];
        $fecha = (string) $data['fecha'];
        $version = (int) $data['version'];
        $motivo = GastoMotivoRule::normalizarMotivoAnulacion($data['motivo'] ?? null);

        if (! $this->access->puedeAcceder($actor->id, $sucursalId)) {
            throw new CajaNotFoundException;
        }

        return DB::transaction(function () use ($sucursalId, $fecha, $version, $motivo, $actor, $ip): Caja {
            $caja = Caja::query()
                ->where('caja.sucursal_id', $sucursalId)
                ->whereDate('caja.fecha', $fecha)
                ->lockForUpdate()
                ->first();

            if ($caja === null) {
                throw new CajaNotFoundException;
            }

            if ($caja->estado === EstadoCaja::ABIERTA) {
                throw new CajaYaAbiertaException('La caja ya está abierta; no hace falta reabrirla.');
            }

            CajaCierreRule::assertVersion($caja, $version);

            $caja->forceFill([
                'estado' => EstadoCaja::ABIERTA->value,
                'monto_contado' => null,
                'diferencia' => null,
                'observaciones' => null,
                'cerrada_por' => null,
                'cerrada_en' => null,
                'reabierta_por' => $actor->id,
                'reabierta_en' => now(),
                'reapertura_motivo' => $motivo,
                'version' => $version + 1,
            ])->save();

            event(new CajaReabierta(
                cajaId: (int) $caja->id,
                sucursalId: $sucursalId,
                fecha: $caja->fecha->toDateString(),
                motivo: $motivo,
                actorId: (int) $actor->id,
                ip: $ip,
            ));

            return $caja->refresh();
        });
    }
}
