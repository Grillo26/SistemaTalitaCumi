<?php

namespace App\Modules\Reportes\Support\Alertas;

use App\Modules\Pacientes\Contracts\TutorResumen;
use App\Modules\Pacientes\Rules\TutorPhoneRule;
use App\Modules\Pacientes\Support\PhoneMask;
use App\Modules\Reportes\Support\ReportesSettings;

/**
 * Construye el mensaje y el enlace `wa.me` de una alerta (09.2/RF-006).
 *
 * No envía nada. El teléfono completo solo se devuelve si el usuario tiene
 * `tutor.ver_contacto`; sin permiso se devuelve la máscara y no hay enlace.
 */
final class AlertaMessageBuilder
{
    public function __construct(
        private readonly AlertaSettings $settings,
        private readonly ReportesSettings $reportes,
    ) {}

    /**
     * @return array{
     *     mensaje:string,
     *     telefono:?string,
     *     telefono_enmascarado:?string,
     *     whatsapp_disponible:bool,
     *     whatsapp_url:?string
     * }
     */
    public function construir(
        ?TutorResumen $tutor,
        string $tutorNombre,
        string $paciente,
        string $concepto,
        string $fecha,
        string $monto,
        string $saldo,
        string $estado,
        bool $puedeVerContacto,
    ): array {
        $nombre = $tutor?->nombreCompleto ?? $tutorNombre;
        $mensaje = str_replace(
            ['{tutor}', '{paciente}', '{concepto}', '{fecha}', '{monto}', '{saldo}', '{estado}'],
            [
                $nombre,
                $paciente,
                $concepto,
                AlertaFecha::legible($fecha),
                $this->monto($monto),
                $this->monto($saldo),
                $estado,
            ],
            $this->settings->mensajePlantilla(),
        );

        $telefono = $tutor === null ? null : TutorPhoneRule::normalize($tutor->telefono);
        $valido = $telefono !== null && TutorPhoneRule::isValidPrincipal($telefono);
        $whatsappDisponible = $puedeVerContacto && $valido && $tutor?->activo === true;

        return [
            'mensaje' => $mensaje,
            'telefono' => $puedeVerContacto ? $telefono : null,
            'telefono_enmascarado' => PhoneMask::mask($tutor?->telefono),
            'whatsapp_disponible' => $whatsappDisponible,
            'whatsapp_url' => $whatsappDisponible
                ? 'https://wa.me/'.rawurlencode($this->numero($telefono)).'?text='.rawurlencode($mensaje)
                : null,
        ];
    }

    private function numero(string $telefono): string
    {
        $prefijo = $this->settings->prefijoPais();

        return str_starts_with($telefono, $prefijo)
            ? $telefono
            : $prefijo.$telefono;
    }

    private function monto(string $valor): string
    {
        $normalizado = bcadd($valor, '0', 2);
        [$entero, $decimales] = array_pad(explode('.', $normalizado, 2), 2, '00');
        $entero = preg_replace('/\B(?=(\d{3})+(?!\d))/', '.', $entero) ?? $entero;

        return trim($this->reportes->simboloMoneda().' '.$entero.','.substr(str_pad($decimales, 2, '0'), 0, 2));
    }
}
