<?php

namespace App\Modules\Pagos\Support\Comprobantes;

use App\Modules\Organizacion\Contracts\ParameterReaderContract;
use App\Modules\Organizacion\Exceptions\ParameterNotFoundException;
use App\Modules\Organizacion\Support\ParameterValue;
use App\Modules\Pagos\Exceptions\Comprobantes\ComprobanteConfiguracionIncompletaException;

/**
 * Lectura de configuración para emitir/reimprimir comprobantes (08.02/RF-013).
 */
final class ComprobanteSettings
{
    private const CLAVES = [
        'nombre_centro',
        'direccion_centro',
        'telefono_centro',
        'centro.logo',
        'comprobante.prefijo',
        'comprobante.formato',
        'comprobante.leyenda_no_factura',
        'moneda',
        'zona_horaria',
    ];

    public function __construct(private readonly ParameterReaderContract $parameters) {}

    /**
     * @return array<string, string>
     */
    public function datos(): array
    {
        $valores = [];
        $faltantes = [];

        foreach (self::CLAVES as $clave) {
            try {
                $valores[$clave] = $this->parameters->obtener($clave);
            } catch (ParameterNotFoundException) {
                $faltantes[] = $clave;
            }
        }

        if ($faltantes !== []) {
            throw new ComprobanteConfiguracionIncompletaException($faltantes);
        }

        return [
            'nombre_centro' => $this->texto($valores['nombre_centro']),
            'direccion_centro' => $this->texto($valores['direccion_centro']),
            'telefono_centro' => $this->texto($valores['telefono_centro']),
            'logo' => $this->texto($valores['centro.logo']),
            'prefijo' => $this->texto($valores['comprobante.prefijo']),
            'formato' => $this->texto($valores['comprobante.formato']),
            'leyenda' => $this->texto($valores['comprobante.leyenda_no_factura']),
            'moneda' => $this->texto($valores['moneda']),
            'moneda_simbolo' => $valores['moneda']->unidad ?? 'Bs',
            'zona' => $this->texto($valores['zona_horaria']),
        ];
    }

    public function zonaHoraria(): string
    {
        try {
            return (string) $this->parameters->obtener('zona_horaria')->valor;
        } catch (ParameterNotFoundException) {
            throw new ComprobanteConfiguracionIncompletaException(['zona_horaria']);
        }
    }

    private function texto(ParameterValue $value): string
    {
        $raw = $value->valor;

        if (is_bool($raw)) {
            return $raw ? '1' : '0';
        }

        return $raw === null ? '' : (string) $raw;
    }
}
