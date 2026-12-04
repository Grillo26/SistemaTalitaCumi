<?php

namespace App\Modules\Reportes\Support\Alertas;

use App\Models\User;
use App\Modules\Reportes\Exceptions\AlertaAuditUnavailableException;
use App\Modules\Reportes\Models\AlertaAtencion;
use App\Modules\Reportes\Support\ReportesModule;
use App\Modules\Seguridad\Models\BitacoraEntry;
use Throwable;

/**
 * Bitácora de atenciones y reversiones de 9.2 (RF-014, RN-009).
 *
 * Es síncrona y fail-closed: el llamador la ejecuta dentro de la transacción.
 * Los snapshots solo contienen referencias, nunca el teléfono ni el mensaje.
 */
final class AlertaAuditRecorder
{
    public function atencion(AlertaAtencion $atencion, User $actor, ?string $ip, bool $reintento = false): void
    {
        $this->escribir([
            'usuario_id' => $actor->id,
            'sucursal_id' => (int) $atencion->sucursal_id,
            'accion' => 'ATENDER',
            'entidad' => ReportesModule::ENTITY_ALERTAS,
            'entidad_id' => (int) $atencion->id,
            'datos_anteriores' => null,
            'datos_nuevos' => $this->snapshot($atencion) + ['reintento' => $reintento],
            'motivo' => null,
            'ip' => $ip,
            'modulo' => ReportesModule::AUDIT_MODULE,
            'resultado' => 'exito',
            'critico' => false,
        ]);
    }

    public function reversion(AlertaAtencion $atencion, User $actor, string $motivo, ?string $ip): void
    {
        $this->escribir([
            'usuario_id' => $actor->id,
            'sucursal_id' => (int) $atencion->sucursal_id,
            'accion' => 'REVERTIR',
            'entidad' => ReportesModule::ENTITY_ALERTAS,
            'entidad_id' => (int) $atencion->id,
            'datos_anteriores' => [
                'atendida_en' => $atencion->atendida_en?->toIso8601String(),
                'usuario_id' => (int) $atencion->usuario_id,
                'observacion' => $atencion->observacion,
            ],
            'datos_nuevos' => $this->snapshot($atencion),
            'motivo' => $motivo,
            'ip' => $ip,
            'modulo' => ReportesModule::AUDIT_MODULE,
            'resultado' => 'exito',
            'critico' => true,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function snapshot(AlertaAtencion $atencion): array
    {
        return [
            'clave' => $atencion->clave,
            'tipo_alerta' => $atencion->tipo_alerta,
            'referencia_tipo' => $atencion->referencia_tipo,
            'referencia_id' => (int) $atencion->referencia_id,
            'paciente_id' => (int) $atencion->paciente_id,
            'tutor_id' => (int) $atencion->tutor_id,
            'fecha_referencia' => $atencion->fecha_referencia?->toDateString(),
            'estado_snapshot' => $atencion->estado_snapshot,
            'saldo_snapshot' => $atencion->saldo_snapshot,
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function escribir(array $payload): void
    {
        try {
            BitacoraEntry::query()->create($payload);
        } catch (Throwable $exception) {
            throw new AlertaAuditUnavailableException($exception);
        }
    }
}
