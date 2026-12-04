<?php

namespace App\Modules\Inventario\Support;

use App\Modules\Inventario\Enums\EstadoArticulo;
use App\Modules\Inventario\Models\ArticuloInventario;
use App\Modules\Inventario\Models\ConteoInventario;

/**
 * Presentación de filas para PDF y exportaciones (10.1/RF-010, RF-011).
 */
final class InventarioReportePresenter
{
    /**
     * @return array<string, mixed>
     */
    public static function articulo(ArticuloInventario $articulo): array
    {
        return [
            'sucursal_codigo' => (string) ($articulo->sucursal?->codigo ?? ''),
            'sucursal' => (string) ($articulo->sucursal?->nombre ?? ''),
            'categoria' => (string) ($articulo->categoria?->nombre ?? ''),
            'nombre' => (string) $articulo->nombre,
            'descripcion' => (string) ($articulo->descripcion ?? ''),
            'unidad' => (string) ($articulo->unidad ?? 'unidad'),
            'cantidad' => (int) $articulo->cantidad,
            'estado' => EstadoArticulo::tryFrom((string) $articulo->estado)?->label()
                ?? (string) $articulo->estado,
            'ultimo_conteo' => self::fecha($articulo->ultimo_conteo?->toDateString()),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function conteo(ConteoInventario $conteo): array
    {
        $esBaja = EstadoArticulo::esBaja((string) $conteo->estado);

        return [
            'fecha' => self::fecha($conteo->fecha?->toDateString()),
            'tipo' => $esBaja ? 'Baja' : 'Conteo',
            'cantidad' => (int) $conteo->cantidad,
            'estado' => EstadoArticulo::tryFrom((string) $conteo->estado)?->label()
                ?? (string) $conteo->estado,
            'observaciones' => (string) ($conteo->observaciones ?? ''),
            'motivo' => (string) ($conteo->motivo ?? ''),
            'usuario' => (string) ($conteo->usuario?->name ?? ''),
            'registrado' => $conteo->created_at?->format('d/m/Y H:i') ?? '',
        ];
    }

    private static function fecha(?string $fecha): string
    {
        if ($fecha === null || $fecha === '') {
            return '—';
        }

        $partes = explode('-', $fecha);

        return count($partes) === 3 ? "{$partes[2]}/{$partes[1]}/{$partes[0]}" : $fecha;
    }
}
