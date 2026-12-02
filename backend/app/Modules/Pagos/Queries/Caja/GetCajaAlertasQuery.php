<?php

namespace App\Modules\Pagos\Queries\Caja;

use App\Models\User;
use App\Modules\Organizacion\Contracts\UserBranchAccessContract;
use App\Modules\Pagos\Models\Caja;
use App\Modules\Pagos\Support\Caja\CajaFecha;
use App\Modules\Pagos\Support\Caja\CajaSettings;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * [08.03/RF-017, RT-004]
 *
 * Alerta visible (sin push): cajas abiertas de días anteriores y cajas de hoy
 * aún abiertas pasada la hora de cierre configurada.
 */
final class GetCajaAlertasQuery
{
    public function __construct(
        private readonly UserBranchAccessContract $access,
        private readonly CajaSettings $settings,
    ) {}

    /**
     * @return list<array<string, mixed>>
     */
    public function __invoke(User $actor, ?int $sucursalId = null): array
    {
        $accesibles = $this->access->accesibles($actor->id);

        if ($accesibles === [] || ($sucursalId !== null && ! in_array($sucursalId, $accesibles, true))) {
            return [];
        }

        $config = $this->settings->datos();
        $hoy = CajaFecha::hoy($this->settings);
        $ahora = CarbonImmutable::now($config['zona']);

        $query = Caja::query()
            ->abiertas()
            ->whereDate('caja.fecha', '<=', $hoy)
            ->whereIn('caja.sucursal_id', $sucursalId === null ? $accesibles : [$sucursalId])
            ->with('sucursal:id,codigo,nombre')
            ->orderBy('caja.fecha')
            ->orderBy('caja.sucursal_id');

        /** @var Collection<int, Caja> $cajas */
        $cajas = $query->get();

        return $cajas
            ->filter(function (Caja $caja) use ($hoy, $ahora, $config): bool {
                if ($caja->fecha->toDateString() < $hoy) {
                    return true;
                }

                return $caja->fecha->toDateString() === $hoy
                    && $ahora->format('H:i') >= $config['hora_cierre'];
            })
            ->map(function (Caja $caja) use ($hoy): array {
                $fecha = $caja->fecha->toDateString();
                $dias = (int) CarbonImmutable::parse($fecha)->diffInDays(CarbonImmutable::parse($hoy));

                return [
                    'caja_id' => (int) $caja->id,
                    'sucursal_id' => (int) $caja->sucursal_id,
                    'sucursal_codigo' => $caja->sucursal?->codigo,
                    'sucursal_nombre' => $caja->sucursal?->nombre,
                    'fecha' => $fecha,
                    'monto_inicial' => (string) $caja->monto_inicial,
                    'abierta_en' => $caja->abierta_en?->toIso8601String(),
                    'dias_abierta' => $dias,
                    'motivo' => $dias > 0
                        ? 'Caja de un día anterior sin cerrar.'
                        : 'Caja del día abierta después de la hora de cierre.',
                ];
            })
            ->values()
            ->all();
    }
}
