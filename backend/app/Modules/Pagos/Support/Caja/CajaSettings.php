<?php

namespace App\Modules\Pagos\Support\Caja;

use App\Modules\Organizacion\Contracts\ParameterReaderContract;
use App\Modules\Organizacion\Exceptions\ParameterNotFoundException;
use App\Modules\Organizacion\Support\ParameterValue;
use App\Modules\Pagos\Exceptions\Caja\CajaConfiguracionIncompletaException;
use App\Modules\Pagos\Support\PagosModule;

/**
 * Configuración de caja leída del catálogo de 01.03 (08.03/RNF-011).
 *
 * No hay valores hardcodeados para el umbral de diferencia ni para la hora de
 * alerta: ambos salen de parámetros.
 */
final class CajaSettings
{
    private const CLAVES = [
        'nombre_centro',
        'direccion_centro',
        'telefono_centro',
        PagosModule::CONFIG_MONEDA,
        PagosModule::CONFIG_ZONA_HORARIA,
        PagosModule::CONFIG_LEYENDA,
        PagosModule::CONFIG_CAJA_UMBRAL,
        PagosModule::CONFIG_HORARIO_CIERRE,
    ];

    public function __construct(private readonly ParameterReaderContract $parameters) {}

    /**
     * @return array{zona: string, moneda: string, moneda_simbolo: string, leyenda: string, umbral: string, hora_cierre: string, centro: array{nombre: string, direccion: string, telefono: string}}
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
            throw new CajaConfiguracionIncompletaException($faltantes);
        }

        return [
            'zona' => $this->texto($valores[PagosModule::CONFIG_ZONA_HORARIA]),
            'moneda' => $this->texto($valores[PagosModule::CONFIG_MONEDA]),
            'moneda_simbolo' => $valores[PagosModule::CONFIG_MONEDA]->unidad ?? 'Bs',
            'leyenda' => $this->texto($valores[PagosModule::CONFIG_LEYENDA]),
            'umbral' => $this->texto($valores[PagosModule::CONFIG_CAJA_UMBRAL]),
            'hora_cierre' => substr($this->texto($valores[PagosModule::CONFIG_HORARIO_CIERRE]), 0, 5),
            'centro' => [
                'nombre' => $this->texto($valores['nombre_centro']),
                'direccion' => $this->texto($valores['direccion_centro']),
                'telefono' => $this->texto($valores['telefono_centro']),
            ],
        ];
    }

    public function zonaHoraria(): string
    {
        return $this->datos()['zona'];
    }

    public function umbralDiferencia(): string
    {
        return $this->datos()['umbral'];
    }

    public function horaCierre(): string
    {
        return $this->datos()['hora_cierre'];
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
