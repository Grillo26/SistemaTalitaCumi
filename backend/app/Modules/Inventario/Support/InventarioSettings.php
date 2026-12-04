<?php

namespace App\Modules\Inventario\Support;

use App\Modules\Organizacion\Contracts\ParameterReaderContract;
use App\Modules\Organizacion\Exceptions\ParameterNotFoundException;

/**
 * Configuración de lectura para las exportaciones del inventario (10.1/RF-010).
 */
final class InventarioSettings
{
    public function __construct(private readonly ParameterReaderContract $parameters) {}

    /**
     * @return array{nombre:string, direccion:string, telefono:string}
     */
    public function centro(): array
    {
        return [
            'nombre' => $this->opcional(InventarioModule::CONFIG_NOMBRE_CENTRO, (string) config('app.name')),
            'direccion' => $this->opcional(InventarioModule::CONFIG_DIRECCION_CENTRO, ''),
            'telefono' => $this->opcional(InventarioModule::CONFIG_TELEFONO_CENTRO, ''),
        ];
    }

    private function opcional(string $clave, string $defecto): string
    {
        try {
            $valor = $this->parameters->obtener($clave)->valor;

            return $valor === null ? $defecto : (string) $valor;
        } catch (ParameterNotFoundException) {
            return $defecto;
        }
    }
}
