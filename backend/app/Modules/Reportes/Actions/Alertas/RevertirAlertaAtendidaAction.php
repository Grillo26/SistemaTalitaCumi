<?php

namespace App\Modules\Reportes\Actions\Alertas;

use App\Models\User;
use App\Modules\Reportes\Exceptions\AlertaNoEncontradaException;
use App\Modules\Reportes\Exceptions\AlertaYaRevertidaException;
use App\Modules\Reportes\Models\AlertaAtencion;
use App\Modules\Reportes\Support\Alertas\AlertaAuditRecorder;
use App\Modules\Reportes\Support\Alertas\AlertaScopeResolver;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Revierte una atención con motivo (09.2/RF-008, RN-009).
 *
 * Solo se expone con `reporte.alertas_revertir`. La alerta vuelve a aparecer
 * en el panel y la bitácora conserva la atención original y la reversión.
 */
final class RevertirAlertaAtendidaAction
{
    public function __construct(
        private readonly AlertaScopeResolver $scope,
        private readonly AlertaAuditRecorder $audit,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function __invoke(int $atencionId, string $motivo, User $actor, ?string $ip): array
    {
        $motivo = trim($motivo);

        if (mb_strlen($motivo) < 5) {
            throw ValidationException::withMessages([
                'motivo_reversion' => 'El motivo debe tener al menos 5 caracteres.',
            ]);
        }

        $atencion = AlertaAtencion::query()->find($atencionId);

        if ($atencion === null) {
            throw new AlertaNoEncontradaException;
        }

        if (! in_array((int) $atencion->sucursal_id, $this->scope->ids($actor, (int) $atencion->sucursal_id), true)) {
            throw new AlertaNoEncontradaException;
        }

        if ($atencion->revertida_en !== null) {
            throw new AlertaYaRevertidaException;
        }

        DB::transaction(function () use ($atencion, $motivo, $actor, $ip): void {
            $atencion->forceFill([
                'revertida_en' => now(),
                'revertida_por' => $actor->id,
                'motivo_reversion' => trim($motivo),
            ])->save();

            $this->audit->reversion($atencion, $actor, trim($motivo), $ip);
        });

        $atencion->refresh();

        return [
            'atencion' => [
                'id' => (int) $atencion->id,
                'clave' => $atencion->clave,
                'atendida_en' => $atencion->atendida_en?->toIso8601String(),
                'usuario_id' => (int) $atencion->usuario_id,
                'observacion' => $atencion->observacion,
                'revertida_en' => $atencion->revertida_en?->toIso8601String(),
                'revertida_por' => $atencion->revertida_por,
                'motivo_reversion' => $atencion->motivo_reversion,
            ],
        ];
    }
}
