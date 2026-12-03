<?php

namespace App\Modules\Reportes\Actions\Alertas;

use App\Models\User;
use App\Modules\Reportes\Enums\EstadoAlertaProximoPago;
use App\Modules\Reportes\Enums\TipoAlertaProximoPago;
use App\Modules\Reportes\Exceptions\AlertaInvalidaException;
use App\Modules\Reportes\Models\AlertaAtencion;
use App\Modules\Reportes\Support\Alertas\AlertaAuditRecorder;
use App\Modules\Reportes\Support\Alertas\AlertaClaveGenerator;
use App\Modules\Reportes\Support\Alertas\AlertaScopeResolver;
use Illuminate\Support\Facades\DB;

/**
 * Marca una alerta como atendida (09.2/RF-008, RN-006).
 *
 * La entidad o cuota se valida contra la base: la clave enviada debe coincidir
 * con la huella calculada por el backend y la referencia debe pertenecer a una
 * sucursal accesible. Es idempotente mientras la atención siga vigente.
 */
final class MarcarAlertaAtendidaAction
{
    public function __construct(
        private readonly AlertaScopeResolver $scope,
        private readonly AlertaClaveGenerator $claves,
        private readonly AlertaAuditRecorder $audit,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function __invoke(array $data, User $actor, ?string $ip): array
    {
        $tipo = (string) $data['tipo_alerta'];
        $referenciaTipo = (string) $data['referencia_tipo'];
        $referenciaId = (int) $data['referencia_id'];
        $sucursalId = (int) $data['sucursal_id'];
        $fecha = (string) $data['fecha_referencia'];
        $estado = (string) $data['estado'];

        if (! in_array($sucursalId, $this->scope->ids($actor, $sucursalId), true)) {
            throw new AlertaInvalidaException('La sucursal de la alerta no está disponible para tu usuario.');
        }

        if ($tipo === TipoAlertaProximoPago::ENTIDAD->value) {
            $referencia = $this->entidad($referenciaTipo, $referenciaId, $sucursalId, $fecha);
            $pacienteId = (int) $referencia->paciente_id;
            $tutorId = (int) $referencia->tutor_responsable_id;
            $clave = $this->claves->entidad(
                tipoEntidad: $referenciaTipo,
                entidadId: $referenciaId,
                sucursalId: $sucursalId,
                fechaReferencia: $fecha,
                estado: $estado,
                saldo: $estado === EstadoAlertaProximoPago::SALDO_PENDIENTE->value
                    ? (string) ($data['saldo'] ?? '')
                    : null,
            );
        } elseif ($tipo === TipoAlertaProximoPago::CUOTA->value) {
            if ($referenciaTipo !== 'cuota') {
                throw new AlertaInvalidaException;
            }

            $referencia = $this->cuota($referenciaId, $sucursalId, $fecha);
            $pacienteId = (int) $referencia->paciente_id;
            $tutorId = (int) $referencia->tutor_id;
            $clave = $this->claves->cuota($referenciaId, $sucursalId, $fecha, $estado);
        } else {
            throw new AlertaInvalidaException;
        }

        if ($pacienteId <= 0 || $tutorId <= 0) {
            throw new AlertaInvalidaException('La alerta no tiene paciente o tutor asociado.');
        }

        if (! hash_equals($clave, (string) $data['clave'])) {
            throw new AlertaInvalidaException('La alerta cambió de condición. Recargá el panel e intentá de nuevo.');
        }

        $existente = AlertaAtencion::query()->where('clave', $clave)->first();

        if ($existente !== null && $existente->revertida_en === null) {
            return [
                'clave' => $clave,
                'atencion' => $this->serializar($existente),
                'ya_atendida' => true,
            ];
        }

        $atencion = DB::transaction(function () use (
            $clave,
            $tipo,
            $referenciaTipo,
            $referenciaId,
            $sucursalId,
            $pacienteId,
            $tutorId,
            $fecha,
            $estado,
            $data,
            $actor,
            $ip,
            $existente,
        ): AlertaAtencion {
            $atencion = AlertaAtencion::query()->updateOrCreate(
                ['clave' => $clave],
                [
                    'tipo_alerta' => $tipo,
                    'referencia_tipo' => $referenciaTipo,
                    'referencia_id' => $referenciaId,
                    'sucursal_id' => $sucursalId,
                    'paciente_id' => $pacienteId,
                    'tutor_id' => $tutorId,
                    'fecha_referencia' => $fecha,
                    'estado_snapshot' => $estado,
                    'saldo_snapshot' => isset($data['saldo']) && $data['saldo'] !== ''
                        ? bcadd((string) $data['saldo'], '0', 2)
                        : null,
                    'atendida_en' => now(),
                    'usuario_id' => $actor->id,
                    'observacion' => isset($data['observacion']) && trim((string) $data['observacion']) !== ''
                        ? trim((string) $data['observacion'])
                        : null,
                    'revertida_en' => null,
                    'revertida_por' => null,
                    'motivo_reversion' => null,
                ],
            );

            $this->audit->atencion($atencion, $actor, $ip, $existente !== null);

            return $atencion;
        });

        return [
            'clave' => $clave,
            'atencion' => $this->serializar($atencion),
            'ya_atendida' => false,
        ];
    }

    private function entidad(
        string $tipo,
        int $id,
        int $sucursalId,
        string $fecha,
    ): object {
        if (! in_array($tipo, ['inscripcion_sala', 'paquete_sesiones'], true)) {
            throw new AlertaInvalidaException;
        }

        $fila = DB::table($tipo.' as e')
            ->join('paciente', 'paciente.id', '=', 'e.paciente_id')
            ->where('e.id', $id)
            ->where('e.sucursal_id', $sucursalId)
            ->whereNotIn('e.estado', ['retirada', 'retirado'])
            ->where('paciente.estado', '!=', 'retirado')
            ->whereDate('e.fecha_fin', $fecha)
            ->first([
                'e.paciente_id',
                'e.tutor_responsable_id',
                'e.fecha_fin',
                'e.estado',
            ]);

        if ($fila === null) {
            throw new AlertaInvalidaException('La inscripción o paquete de la alerta no existe o no está vigente.');
        }

        return $fila;
    }

    private function cuota(int $cuotaId, int $sucursalId, string $fecha): object
    {
        $fila = DB::table('cuota')
            ->join('plan_cuotas', 'plan_cuotas.id', '=', 'cuota.plan_cuotas_id')
            ->where('cuota.id', $cuotaId)
            ->where('plan_cuotas.sucursal_id', $sucursalId)
            ->where('plan_cuotas.estado', 'activo')
            ->where('cuota.estado', '!=', 'anulada')
            ->whereDate('cuota.fecha_vencimiento', $fecha)
            ->first([
                'plan_cuotas.paciente_id',
                'plan_cuotas.tutor_id',
                'cuota.fecha_vencimiento',
                'cuota.estado',
            ]);

        if ($fila === null) {
            throw new AlertaInvalidaException('La cuota de la alerta no existe o no pertenece a la sucursal.');
        }

        return $fila;
    }

    /**
     * @return array<string, mixed>
     */
    private function serializar(AlertaAtencion $atencion): array
    {
        return [
            'id' => (int) $atencion->id,
            'clave' => $atencion->clave,
            'atendida_en' => $atencion->atendida_en?->toIso8601String(),
            'usuario_id' => (int) $atencion->usuario_id,
            'observacion' => $atencion->observacion,
            'revertida_en' => $atencion->revertida_en?->toIso8601String(),
            'revertida_por' => $atencion->revertida_por,
            'motivo_reversion' => $atencion->motivo_reversion,
        ];
    }
}
