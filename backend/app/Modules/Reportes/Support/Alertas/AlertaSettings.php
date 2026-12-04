<?php

namespace App\Modules\Reportes\Support\Alertas;

use App\Modules\Organizacion\Contracts\ParameterReaderContract;
use App\Modules\Organizacion\Exceptions\ParameterNotFoundException;
use App\Modules\Reportes\Exceptions\ReporteConfiguracionIncompletaException;
use App\Modules\Reportes\Support\ReportesSettings;

/**
 * Configuración de lectura de 9.2.
 *
 * La zona horaria y la ventana se reutilizan de 01.03; el panel no las
 * hardcodea. `dias_alerta_vencimiento` es el mismo parámetro que usa 08.05.
 */
final class AlertaSettings
{
    public const DIAS_ALERTA = 'dias_alerta_vencimiento';

    public const MENSAJE_WHATSAPP = 'mensaje_whatsapp';

    public const PREFIJO_PAIS = 'whatsapp.prefijo_pais';

    public const VENTANA_MINIMA = 1;

    public const VENTANA_MAXIMA = 30;

    public function __construct(
        private readonly ParameterReaderContract $parametros,
        private readonly ReportesSettings $reportes,
    ) {}

    public function zona(): string
    {
        return $this->reportes->zona();
    }

    public function hoy(): string
    {
        return now($this->zona())->toDateString();
    }

    public function ventanaDias(): int
    {
        try {
            $valor = (int) $this->parametros->obtener(self::DIAS_ALERTA)->valor;
        } catch (ParameterNotFoundException) {
            throw new ReporteConfiguracionIncompletaException(
                'Falta el parámetro dias_alerta_vencimiento. No se pueden calcular las alertas.',
            );
        }

        return max(self::VENTANA_MINIMA, min(self::VENTANA_MAXIMA, $valor));
    }

    public function mensajePlantilla(): string
    {
        try {
            $valor = trim((string) $this->parametros->obtener(self::MENSAJE_WHATSAPP)->valor);
        } catch (ParameterNotFoundException) {
            return 'Hola {tutor}, le recordamos que el pago de {concepto} vence el {fecha}. Gracias, TalitaCumi.';
        }

        return $valor !== ''
            ? $valor
            : 'Hola {tutor}, le recordamos que el pago de {concepto} vence el {fecha}. Gracias, TalitaCumi.';
    }

    public function prefijoPais(): string
    {
        try {
            $valor = (string) $this->parametros->obtener(self::PREFIJO_PAIS)->valor;
        } catch (ParameterNotFoundException) {
            return '591';
        }

        $digitos = preg_replace('/\D+/', '', $valor) ?? '';

        return $digitos === '' ? '591' : $digitos;
    }
}
