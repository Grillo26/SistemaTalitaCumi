<?php

namespace App\Modules\Inventario\Support;

use App\Modules\Inventario\Enums\EstadoArticulo;
use App\Modules\Inventario\Models\ArticuloInventario;
use App\Modules\Inventario\Models\ConteoInventario;
use Illuminate\Database\Eloquent\Collection;

/**
 * Exportación CSV compatible con Excel (10.1/RF-011).
 *
 * Usa BOM UTF-8, separador `;` y escape de fórmulas.
 */
final class InventarioCsvExporter
{
    public const DELIMITER = ';';

    private const HEADERS_ARTICULOS = [
        'Sucursal código',
        'Sucursal',
        'Categoría',
        'Artículo',
        'Descripción',
        'Unidad',
        'Cantidad',
        'Estado',
        'Último conteo',
    ];

    private const HEADERS_HISTORIAL = [
        'Sucursal',
        'Categoría',
        'Artículo',
        'Fecha',
        'Tipo',
        'Cantidad',
        'Unidad',
        'Estado',
        'Observaciones',
        'Motivo',
        'Usuario',
        'Registrado',
    ];

    /**
     * @param  Collection<int, ArticuloInventario>  $articulos
     * @param  resource  $handle
     */
    public function escribirArticulos(Collection $articulos, mixed $handle): void
    {
        fwrite($handle, "\xEF\xBB\xBF");
        fputcsv($handle, self::HEADERS_ARTICULOS, self::DELIMITER, '"', '');

        foreach ($articulos as $articulo) {
            fputcsv($handle, [
                $this->seguro((string) ($articulo->sucursal?->codigo ?? '')),
                $this->seguro((string) ($articulo->sucursal?->nombre ?? '')),
                $this->seguro((string) ($articulo->categoria?->nombre ?? '')),
                $this->seguro((string) $articulo->nombre),
                $this->seguro((string) ($articulo->descripcion ?? '')),
                $this->seguro((string) ($articulo->unidad ?? 'unidad')),
                (int) $articulo->cantidad,
                $this->seguro($this->estadoLabel((string) $articulo->estado)),
                $this->fecha($articulo->ultimo_conteo?->toDateString()),
            ], self::DELIMITER, '"', '');
        }
    }

    /**
     * @param  Collection<int, ConteoInventario>  $conteos
     * @param  resource  $handle
     */
    public function escribirHistorial(
        ArticuloInventario $articulo,
        Collection $conteos,
        mixed $handle,
    ): void {
        fwrite($handle, "\xEF\xBB\xBF");
        fputcsv($handle, self::HEADERS_HISTORIAL, self::DELIMITER, '"', '');

        foreach ($conteos as $conteo) {
            $esBaja = (string) $conteo->estado === 'de_baja';

            fputcsv($handle, [
                $this->seguro((string) ($articulo->sucursal?->nombre ?? '')),
                $this->seguro((string) ($articulo->categoria?->nombre ?? '')),
                $this->seguro((string) $articulo->nombre),
                $this->fecha($conteo->fecha?->toDateString()),
                $esBaja ? 'Baja' : 'Conteo',
                (int) $conteo->cantidad,
                $this->seguro((string) ($articulo->unidad ?? 'unidad')),
                $this->seguro($this->estadoLabel((string) $conteo->estado)),
                $this->seguro((string) ($conteo->observaciones ?? '')),
                $this->seguro((string) ($conteo->motivo ?? '')),
                $this->seguro((string) ($conteo->usuario?->name ?? '')),
                $this->seguro($conteo->created_at?->toIso8601String() ?? ''),
            ], self::DELIMITER, '"', '');
        }
    }

    private function estadoLabel(string $estado): string
    {
        return EstadoArticulo::tryFrom($estado)?->label() ?? $estado;
    }

    private function fecha(?string $fecha): string
    {
        if ($fecha === null || $fecha === '') {
            return '—';
        }

        $partes = explode('-', $fecha);

        return count($partes) === 3 ? "{$partes[2]}/{$partes[1]}/{$partes[0]}" : $fecha;
    }

    private function seguro(?string $valor): string
    {
        $valor = (string) $valor;

        return preg_match('/^[=+\-@]/', $valor) === 1 ? "'".$valor : $valor;
    }
}
