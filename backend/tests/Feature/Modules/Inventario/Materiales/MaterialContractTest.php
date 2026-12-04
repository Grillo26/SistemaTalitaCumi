<?php

namespace Tests\Feature\Modules\Inventario\Materiales;

use App\Modules\Inventario\Contracts\MaterialDirectoryContract;
use App\Modules\Inventario\Contracts\MaterialStockContract;
use App\Modules\Inventario\Exceptions\MaterialInactivoException;
use App\Modules\Inventario\Exceptions\MaterialSinStockException;
use App\Modules\Inventario\Models\MaterialStockMovimiento;
use App\Modules\Inventario\Models\MaterialStockSucursal;

final class MaterialContractTest extends MaterialesTestCase
{
    public function test_directory_enforces_active_and_stock(): void
    {
        $branch = $this->branch();
        $material = $this->material(['activo' => true]);
        $this->stock($material, $branch, 3);

        $directory = app(MaterialDirectoryContract::class);

        $resumen = $directory->obtenerParaVenta($material->id, $branch->id, 2);
        $this->assertSame(3, $resumen->stock);
        $this->assertSame((string) $material->precio, $resumen->precio);
        $this->assertSame(3, $directory->stockDisponible($material->id, $branch->id));

        $material->activo = false;
        $material->save();

        $this->expectException(MaterialInactivoException::class);
        $directory->obtenerParaVenta($material->id, $branch->id, 1);
    }

    public function test_directory_rejects_insufficient_stock(): void
    {
        $branch = $this->branch();
        $material = $this->material(['activo' => true]);
        $this->stock($material, $branch, 1);

        $this->expectException(MaterialSinStockException::class);
        app(MaterialDirectoryContract::class)->obtenerParaVenta($material->id, $branch->id, 2);
    }

    public function test_stock_contract_discounts_and_replenishes(): void
    {
        $branch = $this->branch();
        $material = $this->material();
        $this->stock($material, $branch, 5);
        $user = $this->actingAsSuperadmin();

        $contract = app(MaterialStockContract::class);

        $contract->descontar($material->id, $branch->id, 2, $user->id, 'venta_material', 99);
        $this->assertSame(3, (int) MaterialStockSucursal::query()
            ->where('material_id', $material->id)
            ->where('sucursal_id', $branch->id)
            ->value('stock'));

        $this->assertDatabaseHas('material_stock_movimiento', [
            'material_id' => $material->id,
            'sucursal_id' => $branch->id,
            'tipo' => 'venta',
            'cantidad' => -2,
            'stock_anterior' => 5,
            'stock_nuevo' => 3,
            'referencia_tipo' => 'venta_material',
            'referencia_id' => 99,
        ]);

        $contract->reponer($material->id, $branch->id, 2, $user->id, 'venta_material', 99, 'Anulación');
        $this->assertSame(5, (int) MaterialStockSucursal::query()
            ->where('material_id', $material->id)
            ->where('sucursal_id', $branch->id)
            ->value('stock'));

        $this->assertSame(2, MaterialStockMovimiento::query()
            ->where('material_id', $material->id)
            ->count());
    }

    public function test_stock_contract_adjusts_with_expected_version(): void
    {
        $branch = $this->branch();
        $material = $this->material();
        $this->stock($material, $branch, 5, 1);
        $user = $this->actingAsSuperadmin();

        $resultado = app(MaterialStockContract::class)->ajustar(
            materialId: $material->id,
            sucursalId: $branch->id,
            stockNuevo: 9,
            motivo: 'Corrección',
            usuarioId: $user->id,
            expectedVersion: 1,
        );

        $this->assertSame(5, $resultado->stockAnterior);
        $this->assertSame(9, $resultado->stockNuevo);
        $this->assertSame(2, $resultado->version);
    }
}
