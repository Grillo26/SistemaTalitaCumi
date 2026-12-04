<?php

namespace App\Modules\Inventario\Support;

use App\Modules\Inventario\Models\MaterialDidactico;

/**
 * Presentación de filas del catálogo para PDF y exportaciones.
 */
final class MaterialReportePresenter
{
    /**
     * @return array<string, mixed>
     */
    public static function material(MaterialDidactico $material): array
    {
        $stock = (int) ($material->stock_actual ?? 0);
        $minimo = (int) $material->stock_minimo;

        return [
            'categoria' => (string) ($material->categoria?->nombre ?? ''),
            'nombre' => (string) $material->nombre,
            'descripcion' => (string) ($material->descripcion ?? ''),
            'precio' => self::importe((string) $material->precio),
            'precio_numero' => (string) $material->precio,
            'stock' => $stock,
            'stock_minimo' => $minimo,
            'estado' => $material->activo ? 'Activo' : 'Inactivo',
            'alerta' => $stock < $minimo ? 'Stock bajo' : '',
        ];
    }

    public static function importe(string $valor): string
    {
        $normalizado = bcadd($valor, '0', 2);
        [$entero, $decimales] = array_pad(explode('.', $normalizado, 2), 2, '00');
        $entero = preg_replace('/\B(?=(\d{3})+(?!\d))/', '.', $entero) ?? $entero;

        return 'Bs. '.$entero.','.str_pad($decimales, 2, '0');
    }
}
