<?php

namespace App\Modules\Reportes\Actions\Alertas;

use App\Models\User;
use App\Modules\Organizacion\Contracts\ParameterAdminContract;
use App\Modules\Reportes\Support\Alertas\AlertaSettings;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Actualiza la ventana y la plantilla de WhatsApp de 9.2 (RF-012).
 *
 * Reutiliza la Action de Organización para conservar validación de tipo/rango,
 * versión, caché y bitácora. Ambas claves se guardan en una transacción.
 */
final class UpdateAlertaConfiguracionAction
{
    public function __construct(private readonly ParameterAdminContract $parametros) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function __invoke(array $data, User $actor): void
    {
        $dias = $data['dias_alerta_vencimiento'] ?? null;
        $mensaje = $data['mensaje_whatsapp'] ?? null;

        if ($dias === null && $mensaje === null) {
            throw ValidationException::withMessages([
                'dias_alerta_vencimiento' => 'Indicá al menos un valor para actualizar.',
            ]);
        }

        DB::transaction(function () use ($dias, $mensaje, $actor): void {
            if (is_array($dias)) {
                $valor = (int) ($dias['valor'] ?? 0);

                if ($valor < AlertaSettings::VENTANA_MINIMA || $valor > AlertaSettings::VENTANA_MAXIMA) {
                    throw ValidationException::withMessages([
                        'dias_alerta_vencimiento.valor' => 'La anticipación debe estar entre 1 y 30 días.',
                    ]);
                }

                $this->parametros->actualizar(
                    clave: AlertaSettings::DIAS_ALERTA,
                    valor: (string) $valor,
                    version: (int) ($dias['version'] ?? 0),
                    actorId: $actor->id,
                    motivo: 'Cambio de ventana de alertas de próximo pago',
                );
            }

            if (is_array($mensaje)) {
                $texto = trim((string) ($mensaje['valor'] ?? ''));

                if ($texto === '' || mb_strlen($texto) > 1000) {
                    throw ValidationException::withMessages([
                        'mensaje_whatsapp.valor' => 'La plantilla debe tener entre 1 y 1000 caracteres.',
                    ]);
                }

                $this->parametros->actualizar(
                    clave: AlertaSettings::MENSAJE_WHATSAPP,
                    valor: $texto,
                    version: (int) ($mensaje['version'] ?? 0),
                    actorId: $actor->id,
                    motivo: 'Cambio de plantilla de WhatsApp de alertas de próximo pago',
                );
            }
        });
    }
}
