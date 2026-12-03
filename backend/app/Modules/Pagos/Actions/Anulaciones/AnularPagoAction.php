<?php

namespace App\Modules\Pagos\Actions\Anulaciones;

use App\Models\User;
use App\Modules\Organizacion\Contracts\UserBranchAccessContract;
use App\Modules\Pacientes\Contracts\PatientDirectoryContract;
use App\Modules\Pagos\Actions\Comprobantes\EmitirComprobanteAnulacionAction;
use App\Modules\Pagos\Actions\PlanCuotas\ReversarImputacionesPagoAction;
use App\Modules\Pagos\Contracts\Anulaciones\VentaMaterialAnulacionContract;
use App\Modules\Pagos\Enums\EstadoPago;
use App\Modules\Pagos\Events\PagoAnulado;
use App\Modules\Pagos\Exceptions\Anulaciones\AnulacionCajaCerradaException;
use App\Modules\Pagos\Exceptions\Anulaciones\AnulacionEfectoCambiadoException;
use App\Modules\Pagos\Exceptions\Anulaciones\AnulacionMotivoInvalidoException;
use App\Modules\Pagos\Exceptions\Anulaciones\AnulacionSaldoInconsistenteException;
use App\Modules\Pagos\Exceptions\Anulaciones\PagoYaAnuladoException;
use App\Modules\Pagos\Exceptions\PagoModuloNoDisponibleException;
use App\Modules\Pagos\Exceptions\PagoNotFoundException;
use App\Modules\Pagos\Models\MotivoAnulacion;
use App\Modules\Pagos\Models\Pago;
use App\Modules\Pagos\Models\PagoAnulacion;
use App\Modules\Pagos\Models\SecuenciaPago;
use App\Modules\Pagos\Queries\Anulaciones\CalcularEfectoAnulacion;
use App\Modules\Pagos\Rules\Anulaciones\MotivoAnulacionRule;
use App\Modules\Pagos\Support\Anulaciones\AnulacionPresenter;
use App\Modules\Pagos\Support\Anulaciones\AnulacionSettings;
use App\Modules\Pagos\Support\Anulaciones\AnulacionSnapshot;
use App\Modules\Seguridad\Contracts\UserDirectoryContract;
use Carbon\CarbonImmutable;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/**
 * [08.04/RF-001, RF-003, RF-004, RF-005, RF-006, RF-007, RF-009, RF-010,
 * RF-011, RF-014, RF-016, RN-001, RN-002, RN-003, RN-004, RN-005, RN-006,
 * RN-008, RN-009, RN-010, RN-011, CU-01, CU-02, CA-001, CA-002, CA-003,
 * CA-004, CA-005, CA-007, CA-008, CA-010]
 *
 * Anulación atómica: bloquea el pago y la secuencia de la sucursal, valida el
 * motivo y el alcance, recalcula el efecto (saldo y caja), compara la huella,
 * crea la anulación, cambia el estado, emite el comprobante de 08.02 y audita.
 * Si cualquier paso falla, no se anula nada.
 */
final class AnularPagoAction
{
    public function __construct(
        private readonly UserBranchAccessContract $access,
        private readonly PatientDirectoryContract $pacientes,
        private readonly UserDirectoryContract $usuarios,
        private readonly CalcularEfectoAnulacion $efecto,
        private readonly AnulacionSettings $settings,
        private readonly EmitirComprobanteAnulacionAction $comprobante,
        private readonly VentaMaterialAnulacionContract $ventaMaterial,
        private readonly ReversarImputacionesPagoAction $reversarImputaciones,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function __invoke(int $pagoId, array $data, User $actor, ?string $ip = null): AnularPagoResultado
    {
        $hoy = $this->settings->hoy();

        try {
            return DB::transaction(function () use ($pagoId, $data, $actor, $ip, $hoy): AnularPagoResultado {
                $accesibles = $this->access->accesibles($actor->id);

                if ($accesibles === []) {
                    throw new PagoNotFoundException;
                }

                $pago = Pago::query()
                    ->porSucursales($accesibles)
                    ->whereKey($pagoId)
                    ->lockForUpdate()
                    ->first();

                if ($pago === null) {
                    throw new PagoNotFoundException;
                }

                if ($pago->estado === EstadoPago::ANULADO) {
                    throw new PagoYaAnuladoException($this->anulacionExistente($pago));
                }

                // Mismo bloqueo que 08.01: serializa altas y anulaciones de la sucursal.
                SecuenciaPago::query()->insertOrIgnore([
                    'sucursal_id' => $pago->sucursal_id,
                    'ultimo_numero' => 0,
                ]);
                SecuenciaPago::query()
                    ->whereKey($pago->sucursal_id)
                    ->lockForUpdate()
                    ->firstOrFail();

                $ventaMaterialId = $pago->getAttribute('venta_material_id') === null
                    ? null
                    : (int) $pago->getAttribute('venta_material_id');

                if ($ventaMaterialId !== null && ! $this->ventaMaterial->disponible()) {
                    throw new PagoModuloNoDisponibleException(
                        'Venta de materiales (módulo 10.3)',
                        'La anulación de ventas de materiales se habilitará con el módulo 10.3.',
                    );
                }

                $motivo = MotivoAnulacion::query()
                    ->whereKey((int) $data['motivo_id'])
                    ->where('motivo_anulacion.activo', true)
                    ->first();

                if ($motivo === null) {
                    throw new AnulacionMotivoInvalidoException;
                }

                $observaciones = MotivoAnulacionRule::normalizarObservaciones(
                    (bool) $motivo->requiere_observacion,
                    $data['observaciones'] ?? null,
                );

                $efecto = ($this->efecto)($pago, $hoy, true);

                if ($efecto->bloqueo !== null) {
                    if ($efecto->bloqueo->codigo === 'CASH_CLOSED') {
                        throw new AnulacionCajaCerradaException(
                            $efecto->imputacion->toArray(),
                            $efecto->toArray(),
                        );
                    }

                    throw new AnulacionSaldoInconsistenteException($efecto->bloqueo->mensaje);
                }

                $hash = (string) ($data['efecto_hash'] ?? '');

                if ($efecto->hash === null || ! hash_equals($efecto->hash, $hash)) {
                    throw new AnulacionEfectoCambiadoException(
                        $efecto->toArray(),
                        (string) $efecto->hash,
                    );
                }

                $paciente = $this->pacientes->resumen((int) $pago->paciente_id);
                $usuarioNombre = $this->usuarios->nombre((int) $actor->id);
                $anuladoEn = CarbonImmutable::now('UTC');

                $anulacion = PagoAnulacion::query()->create([
                    'pago_id' => $pago->id,
                    'sucursal_id' => $pago->sucursal_id,
                    'paciente_id' => $pago->paciente_id,
                    'paciente_codigo_snapshot' => $paciente->codigo,
                    'motivo_id' => $motivo->id,
                    'motivo_codigo_snapshot' => $motivo->codigo,
                    'motivo_nombre_snapshot' => $motivo->nombre,
                    'observaciones' => $observaciones,
                    'usuario_id' => $actor->id,
                    'usuario_nombre_snapshot' => $usuarioNombre,
                    'anulado_en' => $anuladoEn,
                    'fecha_imputacion' => $efecto->imputacion->fechaImputacion,
                    'es_ajuste' => $efecto->imputacion->esAjuste,
                    'caja_id' => $efecto->imputacion->cajaId,
                    'caja_estado_snapshot' => $efecto->imputacion->estadoCaja->value,
                    'saldo_antes' => $efecto->saldoAntes,
                    'saldo_despues' => $efecto->saldoDespues,
                ]);

                $pago->forceFill([
                    'estado' => EstadoPago::ANULADO->value,
                    'anulado_en' => $anuladoEn,
                    'anulado_por' => $actor->id,
                    'motivo_anulacion' => $motivo->nombre,
                ])->save();

                $pago->refresh();

                ($this->reversarImputaciones)(
                    pagoId: (int) $pago->id,
                    actorId: (int) $actor->id,
                    motivo: 'Anulación de pago: '.$motivo->nombre,
                    ip: $ip,
                );

                if ($ventaMaterialId !== null) {
                    $this->ventaMaterial->registrarDevolucionPorAnulacion(
                        $ventaMaterialId,
                        (int) $pago->id,
                        $motivo->codigo,
                        $observaciones,
                        (int) $actor->id,
                    );
                }

                $comprobante = ($this->comprobante)(
                    $pago,
                    $motivo->nombre,
                    $anuladoEn,
                    $actor,
                    $ip,
                );

                $anulacion->load(['pago', 'comprobanteAnulacion', 'motivo']);

                event(new PagoAnulado(
                    pagoId: (int) $pago->id,
                    anulacionId: (int) $anulacion->id,
                    sucursalId: (int) $pago->sucursal_id,
                    pacienteId: (int) $pago->paciente_id,
                    numeroCorrelativo: (string) $pago->numero_correlativo,
                    monto: (string) $pago->monto,
                    medioPago: (string) $pago->medio_pago,
                    motivoCodigo: (string) $motivo->codigo,
                    motivoNombre: (string) $motivo->nombre,
                    observaciones: $observaciones,
                    saldoAntes: $efecto->saldoAntes,
                    saldoDespues: $efecto->saldoDespues,
                    fechaPago: $pago->fecha_pago->toDateString(),
                    fechaImputacion: $efecto->imputacion->fechaImputacion,
                    esAjuste: $efecto->imputacion->esAjuste,
                    cajaId: $efecto->imputacion->cajaId,
                    cajaEstado: $efecto->imputacion->estadoCaja->value,
                    grupoPagoId: (string) $pago->grupo_pago_id,
                    anteriores: AnulacionSnapshot::anteriores($pago, $efecto),
                    nuevos: AnulacionSnapshot::nuevos($anulacion, $efecto),
                    actorId: (int) $actor->id,
                    ip: $ip,
                    anuladoEn: $anuladoEn->toIso8601String(),
                ));

                $grupo = Pago::query()
                    ->where('pago.grupo_pago_id', $pago->grupo_pago_id)
                    ->orderBy('pago.id')
                    ->get();

                return new AnularPagoResultado(
                    pago: $pago,
                    anulacion: $anulacion,
                    comprobante: $comprobante,
                    efecto: $efecto,
                    grupo: $grupo,
                );
            });
        } catch (UniqueConstraintViolationException) {
            // Respaldo de RF-011: otra transacción ganó la carrera.
            throw new PagoYaAnuladoException;
        }
    }

    /**
     * @return array<string, mixed>|null
     */
    private function anulacionExistente(Pago $pago): ?array
    {
        $anulacion = PagoAnulacion::query()
            ->where('pago_anulacion.pago_id', $pago->id)
            ->with(['pago', 'comprobanteAnulacion'])
            ->first();

        return $anulacion === null ? null : AnulacionPresenter::fila($anulacion);
    }
}
