<?php

namespace App\Modules\Pagos\Queries\Caja;

use App\Models\User;
use App\Modules\Organizacion\Contracts\UserBranchAccessContract;
use App\Modules\Pagos\Enums\EstadoCaja;
use App\Modules\Pagos\Enums\EstadoCajaDia;
use App\Modules\Pagos\Exceptions\Caja\CajaNotFoundException;
use App\Modules\Pagos\Models\Caja;
use App\Modules\Pagos\Models\CajaCierre;
use App\Modules\Pagos\Rules\Caja\CajaEstadoDiaRule;
use App\Modules\Pagos\Support\Caja\CajaAbilities;
use App\Modules\Pagos\Support\Caja\CajaFecha;
use App\Modules\Pagos\Support\Caja\CajaPresenter;
use App\Modules\Pagos\Support\Caja\CajaSettings;
use Carbon\CarbonImmutable;

/**
 * [08.03/RF-003, RF-004, RF-012, RF-015, RF-017, CA-003, CA-010]
 *
 * Estado del día de una sucursal: sin caja, abierta o cerrada, con totales,
 * pagos, gastos, último cierre y alerta. No expone datos de pacientes.
 */
final class GetCajaDiaQuery
{
    public function __construct(
        private readonly UserBranchAccessContract $access,
        private readonly CajaSettings $settings,
        private readonly CajaTotalesQuery $totales,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function __invoke(User $actor, ?int $sucursalId, ?string $fecha): array
    {
        $accesibles = $this->access->accesibles($actor->id);

        if ($accesibles === []) {
            throw new CajaNotFoundException;
        }

        if ($sucursalId !== null && ! in_array($sucursalId, $accesibles, true)) {
            throw new CajaNotFoundException;
        }

        $sucursalId ??= $accesibles[0];
        $config = $this->settings->datos();
        $fecha = CajaFecha::resolver($this->settings, $fecha);
        $hoy = CajaFecha::hoy($this->settings);

        $caja = Caja::query()
            ->where('caja.sucursal_id', $sucursalId)
            ->whereDate('caja.fecha', $fecha)
            ->first();

        $estadoDia = CajaEstadoDiaRule::para($caja);
        $totales = ($this->totales)(
            $sucursalId,
            $fecha,
            $caja === null ? '0.00' : (string) $caja->monto_inicial,
            $caja?->id,
        );

        $pagos = $this->totales->pagos($sucursalId, $fecha);
        $anulaciones = $this->totales->anulaciones($sucursalId, $fecha);
        $gastos = $caja === null ? collect() : $this->totales->gastos((int) $caja->id);

        $ultimoCierre = $caja === null
            ? null
            : CajaCierre::query()
                ->where('caja_cierre.caja_id', $caja->id)
                ->with(['entregas', 'reemplazadoPor:id,reemplaza_a_id', 'sucursal:id,codigo,nombre'])
                ->orderByDesc('caja_cierre.version')
                ->first();

        [$alerta, $motivoAlerta] = $this->alerta($caja, $fecha, $hoy, $config['hora_cierre'], $config['zona']);

        return [
            'sucursal_id' => $sucursalId,
            'fecha' => $fecha,
            'fecha_es_hoy' => $fecha === $hoy,
            'estado_dia' => $estadoDia->value,
            'estado_dia_label' => $estadoDia->label(),
            'caja' => $caja === null ? null : CajaPresenter::fila($caja),
            'totales' => $totales->toArray(),
            'pagos' => $pagos->map(static fn ($pago): array => CajaPresenter::pago($pago))->values()->all(),
            'ajustes_anulacion' => $anulaciones
                ->filter(static fn ($anulacion): bool => $anulacion->es_ajuste && $anulacion->pago !== null)
                ->map(static fn ($anulacion): array => CajaPresenter::ajuste($anulacion))
                ->values()
                ->all(),
            'pagos_pendientes_caja' => $estadoDia === EstadoCajaDia::SIN_CAJA ? $pagos->count() : 0,
            'gastos' => $gastos->map(static fn ($gasto): array => CajaPresenter::gasto($gasto))->values()->all(),
            'ultimo_cierre' => $ultimoCierre === null ? null : CajaPresenter::cierre($ultimoCierre),
            'alerta_cierre' => $alerta,
            'alerta_motivo' => $motivoAlerta,
            'umbral_diferencia' => $config['umbral'],
            'hora_cierre' => $config['hora_cierre'],
            'puede_abrir' => $fecha === $hoy && $caja === null,
            'puede_operar' => $caja !== null && $caja->estado === EstadoCaja::ABIERTA,
            'can' => CajaAbilities::for($actor),
        ];
    }

    /**
     * @return array{0: bool, 1: ?string}
     */
    private function alerta(
        ?Caja $caja,
        string $fecha,
        string $hoy,
        string $horaCierre,
        string $zona,
    ): array {
        if ($caja === null || $caja->estado !== EstadoCaja::ABIERTA) {
            return [false, null];
        }

        if ($fecha < $hoy) {
            return [true, 'La caja de un día anterior sigue abierta. Cerrala o solicitá la reapertura correspondiente.'];
        }

        $ahora = CarbonImmutable::now($zona);

        if ($fecha === $hoy && $ahora->format('H:i') >= $horaCierre) {
            return [true, 'Pasó la hora de cierre y la caja del día sigue abierta.'];
        }

        return [false, null];
    }
}
