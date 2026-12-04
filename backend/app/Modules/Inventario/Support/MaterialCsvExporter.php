<?php

namespace App\Modules\Inventario\Support;

use App\Modules\Inventario\Models\MaterialDidactico;
use Illuminate\Database\Eloquent\Collection;

/**
 * Exportación CSV compatible con Excel del catálogo (10.2/RF-011).
 */
final class MaterialCsvExporter
{
    public const DELIMITER = ';';

    private const HEADERS = [
        'Sucursal',
        'Categoría',
        'Material',
        'Descripción',
        'Precio (Bs.)',
        'Stock',
        'Stock mínimo',
        'Estado',
        'Alerta',
    ];

    /**
     * @param  Collection<int, MaterialDidactico>  $materiales
     * @param  resource  $handle
     */
    public function escribir(Collection $materiales, mixed $handle, string $sucursal = ''): void
    {
        fwrite($handle, "\xEF\xBB\xBF");
        fputcsv($handle, self::HEADERS, self::DELIMITER, '"', '');

        foreach ($materiales as $material) {
            $stock = (int) ($material->stock_actual ?? 0);
            $minimo = (int) $material->stock_minimo;

            fputcsv($handle, [
                $this->seguro($sucursal),
                $this->seguro((string) ($material->categoria?->nombre ?? '')),
                $this->seguro((string) $material->nombre),
                $this->seguro((string) ($material->descripcion ?? '')),
                (string) $material->precio,
                $stock,
                $minimo,
                $material->activo ? 'Activo' : 'Inactivo',
                $stock < $minimo ? 'Stock bajo' : '',
            ], self::DELIMITER, '"', '');
        }
    }

    private function seguro(?string $valor): string
    {
        $valor = (string) $valor;

        return preg_match('/^[=+\-@]/', $valor) === 1 ? "'".$valor : $valor;
    }
}
