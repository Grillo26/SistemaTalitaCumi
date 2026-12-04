<?php

namespace App\Modules\Inventario\Contracts;

use App\Modules\Inventario\Enums\TipoMovimientoStock;
use App\Modules\Inventario\Exceptions\MaterialConcurrencyException;
use App\Modules\Inventario\Exceptions\MaterialInactivoException;
use App\Modules\Inventario\Exceptions\MaterialNotFoundException;
use App\Modules\Inventario\Exceptions\MaterialSinStockException;
use App\Modules\Inventario\Exceptions\StockMaterialInvalidoException;
use App\Modules\Inventario\Exceptions\StockSinCambiosException;
use App\Modules\Inventario\Models\MaterialDidactico;
use App\Modules\Inventario\Models\MaterialStockMovimiento;
use App\Modules\Inventario\Models\MaterialStockSucursal;
use App\Modules\Inventario\Rules\MotivoObligatorioRule;
use App\Modules\Inventario\Rules\StockMaterialRule;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

/**
 * Implementación transaccional del stock de materiales (10.2, 10.3).
 */
final class EloquentMaterialStock implements MaterialStockContract
{
    public function descontar(
        int $materialId,
        int $sucursalId,
        int $cantidad,
        int $usuarioId,
        string $referenciaTipo,
        int $referenciaId,
    ): void {
        $cantidad = $this->cantidadPositiva($cantidad);

        DB::transaction(function () use (
            $materialId,
            $sucursalId,
            $cantidad,
            $usuarioId,
            $referenciaTipo,
            $referenciaId,
        ): void {
            $material = MaterialDidactico::query()
                ->whereKey($materialId)
                ->lockForUpdate()
                ->first();

            if ($material === null) {
                throw new MaterialNotFoundException($materialId);
            }

            if (! $material->activo) {
                throw new MaterialInactivoException;
            }

            $stock = MaterialStockSucursal::query()
                ->where('material_id', $materialId)
                ->where('sucursal_id', $sucursalId)
                ->lockForUpdate()
                ->first();

            $stockActual = $stock?->stock ?? 0;

            if ($stock === null || (int) $stock->stock < $cantidad) {
                throw new MaterialSinStockException($materialId, (int) $stockActual, $cantidad);
            }

            $anterior = (int) $stock->stock;
            $nuevo = $anterior - $cantidad;

            $stock->stock = $nuevo;
            $stock->version = (int) $stock->version + 1;
            $stock->save();

            $this->movimiento(
                materialId: $materialId,
                sucursalId: $sucursalId,
                tipo: TipoMovimientoStock::VENTA,
                cantidad: -$cantidad,
                stockAnterior: $anterior,
                stockNuevo: $nuevo,
                motivo: null,
                referenciaTipo: $referenciaTipo,
                referenciaId: $referenciaId,
                usuarioId: $usuarioId,
            );
        });
    }

    public function reponer(
        int $materialId,
        int $sucursalId,
        int $cantidad,
        int $usuarioId,
        string $referenciaTipo,
        int $referenciaId,
        ?string $motivo = null,
    ): void {
        $cantidad = $this->cantidadPositiva($cantidad);

        DB::transaction(function () use (
            $materialId,
            $sucursalId,
            $cantidad,
            $usuarioId,
            $referenciaTipo,
            $referenciaId,
            $motivo,
        ): void {
            if (! MaterialDidactico::query()->whereKey($materialId)->exists()) {
                throw new MaterialNotFoundException($materialId);
            }

            $stock = MaterialStockSucursal::query()
                ->where('material_id', $materialId)
                ->where('sucursal_id', $sucursalId)
                ->lockForUpdate()
                ->first();

            if ($stock === null) {
                $stock = MaterialStockSucursal::query()->create([
                    'material_id' => $materialId,
                    'sucursal_id' => $sucursalId,
                    'stock' => 0,
                    'version' => 1,
                ]);
            }

            $anterior = (int) $stock->stock;
            $nuevo = $anterior + $cantidad;

            $stock->stock = $nuevo;
            $stock->version = (int) $stock->version + 1;
            $stock->save();

            $this->movimiento(
                materialId: $materialId,
                sucursalId: $sucursalId,
                tipo: TipoMovimientoStock::ANULACION,
                cantidad: $cantidad,
                stockAnterior: $anterior,
                stockNuevo: $nuevo,
                motivo: $this->nullable($motivo),
                referenciaTipo: $referenciaTipo,
                referenciaId: $referenciaId,
                usuarioId: $usuarioId,
            );
        });
    }

    public function ajustar(
        int $materialId,
        int $sucursalId,
        int $stockNuevo,
        string $motivo,
        int $usuarioId,
        ?int $expectedVersion = null,
    ): MaterialStockResultado {
        $stockNuevo = StockMaterialRule::assertValido($stockNuevo);
        $motivo = MotivoObligatorioRule::require($motivo, 'El motivo del ajuste es obligatorio.');

        return DB::transaction(function () use (
            $materialId,
            $sucursalId,
            $stockNuevo,
            $motivo,
            $usuarioId,
            $expectedVersion,
        ): MaterialStockResultado {
            if (! MaterialDidactico::query()->whereKey($materialId)->exists()) {
                throw new MaterialNotFoundException($materialId);
            }

            $stock = MaterialStockSucursal::query()
                ->where('material_id', $materialId)
                ->where('sucursal_id', $sucursalId)
                ->lockForUpdate()
                ->first();

            if ($stock === null) {
                try {
                    $stock = MaterialStockSucursal::query()->create([
                        'material_id' => $materialId,
                        'sucursal_id' => $sucursalId,
                        'stock' => 0,
                        'version' => 1,
                    ]);
                } catch (QueryException) {
                    throw new MaterialConcurrencyException('stock');
                }
            }

            $anterior = (int) $stock->stock;

            if ($expectedVersion !== null && (int) $stock->version !== $expectedVersion) {
                throw new MaterialConcurrencyException('stock');
            }

            if ($anterior === $stockNuevo) {
                throw new StockSinCambiosException;
            }

            $stock->stock = $stockNuevo;
            $stock->version = (int) $stock->version + 1;
            $stock->save();

            $movimiento = $this->movimiento(
                materialId: $materialId,
                sucursalId: $sucursalId,
                tipo: TipoMovimientoStock::AJUSTE,
                cantidad: $stockNuevo - $anterior,
                stockAnterior: $anterior,
                stockNuevo: $stockNuevo,
                motivo: $motivo,
                referenciaTipo: null,
                referenciaId: null,
                usuarioId: $usuarioId,
            );

            return new MaterialStockResultado(
                materialId: $materialId,
                sucursalId: $sucursalId,
                stockAnterior: $anterior,
                stockNuevo: $stockNuevo,
                version: (int) $stock->version,
                movimientoId: (int) $movimiento->id,
            );
        });
    }

    private function cantidadPositiva(int $cantidad): int
    {
        if ($cantidad <= 0) {
            throw new StockMaterialInvalidoException('La cantidad debe ser mayor que cero.');
        }

        return $cantidad;
    }

    private function movimiento(
        int $materialId,
        int $sucursalId,
        TipoMovimientoStock $tipo,
        int $cantidad,
        int $stockAnterior,
        int $stockNuevo,
        ?string $motivo,
        ?string $referenciaTipo,
        ?int $referenciaId,
        int $usuarioId,
    ): MaterialStockMovimiento {
        return MaterialStockMovimiento::query()->create([
            'material_id' => $materialId,
            'sucursal_id' => $sucursalId,
            'tipo' => $tipo->value,
            'cantidad' => $cantidad,
            'stock_anterior' => $stockAnterior,
            'stock_nuevo' => $stockNuevo,
            'motivo' => $motivo,
            'referencia_tipo' => $referenciaTipo,
            'referencia_id' => $referenciaId,
            'usuario_id' => $usuarioId,
        ]);
    }

    private function nullable(?string $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }
}
