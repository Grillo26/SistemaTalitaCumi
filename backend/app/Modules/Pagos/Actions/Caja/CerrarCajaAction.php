<?php

namespace App\Modules\Pagos\Actions\Caja;

use App\Models\User;
use App\Modules\Organizacion\Contracts\UserBranchAccessContract;
use App\Modules\Pagos\Enums\EstadoCaja;
use App\Modules\Pagos\Events\Caja\CajaCerrada;
use App\Modules\Pagos\Exceptions\Caja\CajaNotFoundException;
use App\Modules\Pagos\Models\Caja;
use App\Modules\Pagos\Models\CajaCierre;
use App\Modules\Pagos\Queries\Caja\CajaTotalesQuery;
use App\Modules\Pagos\Rules\Caja\CajaCierreRule;
use App\Modules\Pagos\Rules\Caja\DiferenciaCajaRule;
use App\Modules\Pagos\Rules\Caja\MontoCajaRule;
use App\Modules\Pagos\Support\Caja\CajaSettings;
use App\Modules\Pagos\Support\Caja\CajaSnapshot;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * [08.03/RF-008, RF-009, RF-010, CU-03, CA-005, RN-005, RN-006]
 *
 * Cierre atómico: bloquea la caja, recalcula los totales dentro de la
 * transacción, valida diferencia/observaciones/confirmación, crea el cierre
 * inmutable y audita antes de confirmar.
 */
final class CerrarCajaAction
{
    public function __construct(
        private readonly UserBranchAccessContract $access,
        private readonly CajaTotalesQuery $totales,
        private readonly CajaSettings $settings,
        private readonly CajaSnapshot $snapshot,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function __invoke(array $data, User $actor, ?string $ip = null): CajaCierre
    {
        $sucursalId = (int) $data['sucursal_id'];
        $fecha = (string) $data['fecha'];
        $version = (int) $data['version'];
        $config = $this->settings->datos();

        if (! $this->access->puedeAcceder($actor->id, $sucursalId)) {
            throw new CajaNotFoundException;
        }

        $contado = MontoCajaRule::normalizar(
            $data['monto_contado'] ?? null,
            true,
            'El efectivo contado debe ser un decimal mayor o igual a cero, con máximo dos decimales.',
        );

        $observaciones = trim((string) ($data['observaciones'] ?? ''));
        $observaciones = $observaciones === '' ? null : $observaciones;
        $confirmar = (bool) ($data['confirmar_diferencia'] ?? false);

        return DB::transaction(function () use (
            $sucursalId,
            $fecha,
            $version,
            $contado,
            $observaciones,
            $confirmar,
            $config,
            $actor,
            $ip,
        ): CajaCierre {
            $caja = Caja::query()
                ->where('caja.sucursal_id', $sucursalId)
                ->whereDate('caja.fecha', $fecha)
                ->lockForUpdate()
                ->first();

            if ($caja === null) {
                throw new CajaNotFoundException('No hay una caja para la sucursal y la fecha indicadas.');
            }

            CajaCierreRule::assertPuedeCerrar($caja);
            CajaCierreRule::assertVersion($caja, $version);

            $totales = ($this->totales)($sucursalId, $fecha, (string) $caja->monto_inicial, (int) $caja->id);
            $diferencia = DiferenciaCajaRule::calcular($totales->esperadoEfectivo, $contado);

            DiferenciaCajaRule::assertObservaciones($diferencia, $observaciones);
            DiferenciaCajaRule::assertConfirmacion($diferencia, $config['umbral'], $confirmar);

            $anterior = CajaCierre::query()
                ->where('caja_cierre.caja_id', $caja->id)
                ->orderByDesc('caja_cierre.version')
                ->lockForUpdate()
                ->first();

            $versionCierre = ((int) ($anterior?->version ?? 0)) + 1;
            $cerradoEn = CarbonImmutable::now();
            $pagos = $this->totales->pagos($sucursalId, $fecha);
            $anulaciones = $this->totales->anulaciones($sucursalId, $fecha);
            $gastos = $this->totales->gastos((int) $caja->id);

            $caja->observaciones = $observaciones;

            $contenido = $this->snapshot->build(
                caja: $caja,
                totales: $totales,
                pagos: $pagos,
                gastos: $gastos,
                actor: $actor,
                cerradoEn: $cerradoEn,
                versionCierre: $versionCierre,
                montoContado: $contado,
                diferencia: $diferencia,
                anulaciones: $anulaciones,
            );

            $cierre = CajaCierre::query()->create([
                'caja_id' => $caja->id,
                'version' => $versionCierre,
                'reemplaza_a_id' => $anterior?->id,
                'sucursal_id' => $caja->sucursal_id,
                'fecha' => $caja->fecha->toDateString(),
                'monto_inicial' => (string) $caja->monto_inicial,
                'efectivo_bruto' => $totales->efectivoBruto,
                'qr_bruto' => $totales->qrBruto,
                'efectivo_anulado' => $totales->efectivoAnulado,
                'qr_anulado' => $totales->qrAnulado,
                'gastos_total' => $totales->gastosTotal,
                'esperado_efectivo' => $totales->esperadoEfectivo,
                'monto_contado' => $contado,
                'diferencia' => $diferencia,
                'observaciones' => $observaciones,
                'contenido' => $contenido,
                'cerrado_por' => $actor->id,
                'cerrado_en' => $cerradoEn,
            ]);

            $caja->forceFill([
                'monto_contado' => $contado,
                'diferencia' => $diferencia,
                'observaciones' => $observaciones,
                'estado' => EstadoCaja::CERRADA->value,
                'cerrada_por' => $actor->id,
                'cerrada_en' => $cerradoEn,
                'version' => $version + 1,
            ])->save();

            event(new CajaCerrada(
                cierreId: (int) $cierre->id,
                cajaId: (int) $caja->id,
                sucursalId: $sucursalId,
                fecha: $caja->fecha->toDateString(),
                version: $versionCierre,
                diferencia: $diferencia,
                actorId: (int) $actor->id,
                ip: $ip,
                critico: ! DiferenciaCajaRule::esCero($diferencia),
            ));

            return $cierre->refresh();
        });
    }
}
