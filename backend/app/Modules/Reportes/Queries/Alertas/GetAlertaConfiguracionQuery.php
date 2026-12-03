<?php

namespace App\Modules\Reportes\Queries\Alertas;

use App\Modules\Organizacion\Contracts\ParameterAdminContract;
use App\Modules\Organizacion\Exceptions\ParameterNotFoundException;
use App\Modules\Reportes\Exceptions\ReporteConfiguracionIncompletaException;
use App\Modules\Reportes\Support\Alertas\AlertaSettings;

/**
 * Configuración de 9.2: ventana de anticipación y plantilla de WhatsApp.
 */
final class GetAlertaConfiguracionQuery
{
    public function __construct(private readonly ParameterAdminContract $parametros) {}

    /**
     * @return array<string, mixed>
     */
    public function __invoke(): array
    {
        try {
            $dias = $this->parametros->detalle(AlertaSettings::DIAS_ALERTA)->toArray();
            $mensaje = $this->parametros->detalle(AlertaSettings::MENSAJE_WHATSAPP)->toArray();
        } catch (ParameterNotFoundException) {
            throw new ReporteConfiguracionIncompletaException(
                'Falta la configuración de alertas (dias_alerta_vencimiento o mensaje_whatsapp).',
            );
        }

        return [
            'dias_alerta_vencimiento' => $dias,
            'mensaje_whatsapp' => $mensaje,
            'placeholders' => [
                '{tutor}',
                '{paciente}',
                '{concepto}',
                '{fecha}',
                '{monto}',
                '{saldo}',
                '{estado}',
            ],
            'ventana' => [
                'minimo' => AlertaSettings::VENTANA_MINIMA,
                'maximo' => AlertaSettings::VENTANA_MAXIMA,
            ],
        ];
    }
}
