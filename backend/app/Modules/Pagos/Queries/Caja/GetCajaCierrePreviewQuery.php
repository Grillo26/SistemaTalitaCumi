<?php

namespace App\Modules\Pagos\Queries\Caja;

use App\Models\User;
use App\Modules\Organizacion\Contracts\UserBranchAccessContract;
use App\Modules\Pagos\Exceptions\Caja\CajaNotFoundException;
use App\Modules\Pagos\Models\Caja;
use App\Modules\Pagos\Rules\Caja\CajaEstadoDiaRule;
use App\Modules\Pagos\Rules\Caja\DiferenciaCajaRule;
use App\Modules\Pagos\Rules\Caja\MontoCajaRule;
use App\Modules\Pagos\Support\Caja\CajaAbilities;
use App\Modules\Pagos\Support\Caja\CajaFecha;
use App\Modules\Pagos\Support\Caja\CajaPresenter;
use App\Modules\Pagos\Support\Caja\CajaSettings;

/**
 * [08.03/RF-008, RF-010, CU-03]
 *
 * Vista previa del cierre con los totales recalculados. Si se informa el
 * efectivo contado, el backend calcula la diferencia, si exige observaciones
 * y si exige confirmación adicional por umbral.
 */
final class GetCajaCierrePreviewQuery
{
    public function __construct(
        private readonly UserBranchAccessContract $access,
        private readonly CajaSettings $settings,
        private readonly CajaTotalesQuery $totales,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function __invoke(User $actor, int $sucursalId, ?string $fecha, mixed $montoContado = null): array
    {
        if (! $this->access->puedeAcceder($actor->id, $sucursalId)) {
            throw new CajaNotFoundException;
        }

        $config = $this->settings->datos();
        $fecha = CajaFecha::resolver($this->settings, $fecha);

        $caja = Caja::query()
            ->where('caja.sucursal_id', $sucursalId)
            ->whereDate('caja.fecha', $fecha)
            ->first();

        CajaEstadoDiaRule::assertAbierta($caja);

        $totales = ($this->totales)($sucursalId, $fecha, (string) $caja->monto_inicial, (int) $caja->id);
        $pagos = $this->totales->pagos($sucursalId, $fecha);
        $gastos = $this->totales->gastos((int) $caja->id);

        $calculo = null;

        if ($montoContado !== null && $montoContado !== '') {
            $contado = MontoCajaRule::normalizar($montoContado, true, 'El efectivo contado debe ser un decimal válido.');
            $diferencia = DiferenciaCajaRule::calcular($totales->esperadoEfectivo, $contado);

            $calculo = [
                'monto_contado' => $contado,
                'diferencia' => $diferencia,
                'requiere_observaciones' => ! DiferenciaCajaRule::esCero($diferencia),
                'requiere_confirmacion' => DiferenciaCajaRule::superaUmbral($diferencia, $config['umbral']),
            ];
        }

        return [
            'caja' => CajaPresenter::fila($caja),
            'totales' => $totales->toArray(),
            'pagos' => $pagos->map(static fn ($pago): array => CajaPresenter::pago($pago))->values()->all(),
            'gastos' => $gastos->map(static fn ($gasto): array => CajaPresenter::gasto($gasto))->values()->all(),
            'umbral_diferencia' => $config['umbral'],
            'calculo' => $calculo,
            'can' => CajaAbilities::for($actor),
        ];
    }
}
