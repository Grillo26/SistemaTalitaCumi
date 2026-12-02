<?php

namespace App\Modules\Pagos\Actions\Caja;

use App\Models\User;
use App\Modules\Organizacion\Contracts\UserBranchAccessContract;
use App\Modules\Pagos\Enums\EstadoGastoCaja;
use App\Modules\Pagos\Events\Caja\CajaGastoRegistrado;
use App\Modules\Pagos\Exceptions\Caja\CajaGastoIdempotenciaConflictoException;
use App\Modules\Pagos\Exceptions\Caja\CajaNotFoundException;
use App\Modules\Pagos\Exceptions\Caja\CajaMotivoInvalidoException;
use App\Modules\Pagos\Models\Caja;
use App\Modules\Pagos\Models\CajaGasto;
use App\Modules\Pagos\Models\CajaGastoMotivo;
use App\Modules\Pagos\Rules\Caja\CajaEstadoDiaRule;
use App\Modules\Pagos\Rules\Caja\GastoMotivoRule;
use App\Modules\Pagos\Rules\Caja\MontoGastoRule;
use App\Modules\Pagos\Rules\PagoIdempotenciaRule;
use App\Modules\Pagos\Support\Caja\CajaSettings;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

/**
 * [08.03/RF-005, RN-004, CU-02, CA-004]
 *
 * Gasto menor con motivo de catálogo + texto, monto > 0 y referencia textual
 * opcional. Idempotente por (caja, usuario, clave). Exige caja abierta.
 */
final class RegistrarCajaGastoAction
{
    public function __construct(
        private readonly UserBranchAccessContract $access,
        private readonly CajaSettings $settings,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function __invoke(array $data, User $actor, ?string $ip = null): RegistrarCajaGastoResultado
    {
        $sucursalId = (int) $data['sucursal_id'];
        $fecha = isset($data['fecha']) && $data['fecha'] !== ''
            ? (string) $data['fecha']
            : CarbonImmutable::now($this->settings->zonaHoraria())->toDateString();

        if (! $this->access->puedeAcceder($actor->id, $sucursalId)) {
            throw new CajaNotFoundException;
        }

        $motivoCodigo = trim((string) ($data['motivo_codigo'] ?? ''));
        $motivo = GastoMotivoRule::normalizarMotivo($data['motivo'] ?? null);
        $monto = MontoGastoRule::normalizar($data['monto'] ?? null);
        $comprobante = GastoMotivoRule::normalizarReferencia($data['comprobante'] ?? null);
        $clave = (string) $data['clave_idempotencia'];

        if (! CajaGastoMotivo::query()->where('codigo', $motivoCodigo)->where('activo', true)->exists()) {
            throw new CajaMotivoInvalidoException('El motivo seleccionado no está activo en el catálogo.');
        }

        $huella = PagoIdempotenciaRule::huella([
            'sucursal_id' => $sucursalId,
            'fecha' => $fecha,
            'motivo_codigo' => $motivoCodigo,
            'motivo' => $motivo,
            'monto' => $monto,
            'comprobante' => $comprobante,
        ]);

        try {
            return DB::transaction(function () use (
                $sucursalId,
                $fecha,
                $motivoCodigo,
                $motivo,
                $monto,
                $comprobante,
                $clave,
                $huella,
                $actor,
                $ip,
            ): RegistrarCajaGastoResultado {
                $caja = Caja::query()
                    ->where('caja.sucursal_id', $sucursalId)
                    ->whereDate('caja.fecha', $fecha)
                    ->lockForUpdate()
                    ->first();

                CajaEstadoDiaRule::assertPermiteGasto($caja);

                $previo = CajaGasto::query()
                    ->where('caja_gasto.caja_id', $caja->id)
                    ->where('caja_gasto.usuario_id', $actor->id)
                    ->where('caja_gasto.clave_idempotencia', $clave)
                    ->first();

                if ($previo !== null) {
                    return $this->replay($previo, $huella);
                }

                $gasto = CajaGasto::query()->create([
                    'caja_id' => $caja->id,
                    'motivo' => $motivo,
                    'motivo_codigo' => $motivoCodigo,
                    'monto' => $monto,
                    'comprobante' => $comprobante,
                    'usuario_id' => $actor->id,
                    'estado' => EstadoGastoCaja::VIGENTE->value,
                    'clave_idempotencia' => $clave,
                    'hash_solicitud' => $huella,
                    'created_at' => now(),
                ]);

                event(new CajaGastoRegistrado(
                    gastoId: (int) $gasto->id,
                    cajaId: (int) $caja->id,
                    sucursalId: $sucursalId,
                    monto: $monto,
                    motivoCodigo: $motivoCodigo,
                    actorId: (int) $actor->id,
                    ip: $ip,
                ));

                return new RegistrarCajaGastoResultado($gasto->refresh(), false);
            });
        } catch (QueryException $exception) {
            if (! $this->esConflictoUnico($exception)) {
                throw $exception;
            }

            $previo = CajaGasto::query()
                ->where('caja_gasto.usuario_id', $actor->id)
                ->where('caja_gasto.clave_idempotencia', $clave)
                ->first();

            if ($previo === null) {
                throw $exception;
            }

            return $this->replay($previo, $huella);
        }
    }

    private function replay(CajaGasto $gasto, string $huella): RegistrarCajaGastoResultado
    {
        if (! hash_equals((string) $gasto->hash_solicitud, $huella)) {
            throw new CajaGastoIdempotenciaConflictoException;
        }

        return new RegistrarCajaGastoResultado($gasto, true);
    }

    private function esConflictoUnico(QueryException $exception): bool
    {
        return $exception->getCode() === '23505'
            || str_contains(mb_strtolower($exception->getMessage()), 'unique')
            || str_contains(mb_strtolower($exception->getMessage()), 'caja_gasto_idempotencia');
    }
}
