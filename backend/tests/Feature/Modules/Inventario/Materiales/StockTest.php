<?php

namespace Tests\Feature\Modules\Inventario\Materiales;

use App\Modules\Inventario\Models\BitacoraEntry;
use App\Modules\Inventario\Models\MaterialStockMovimiento;

final class StockTest extends MaterialesTestCase
{
    public function test_adjust_stock_updates_current_stock_and_records_movement(): void
    {
        $branch = $this->branch();
        $material = $this->material();
        $this->stock($material, $branch, 5, 1);
        $user = $this->actingAsSuperadmin();

        $this->postJson("/api/inventario/materiales/{$material->id}/stock", $this->stockPayload($branch, [
            'stock_nuevo' => 8,
            'motivo' => 'Merma corregida',
            'version' => 1,
        ]))
            ->assertOk()
            ->assertJsonPath('data.stock.stock_anterior', 5)
            ->assertJsonPath('data.stock.stock_nuevo', 8)
            ->assertJsonPath('data.stock.version', 2)
            ->assertJsonPath('data.material.stocks.0.stock', 8);

        $this->assertDatabaseHas('material_stock_sucursal', [
            'material_id' => $material->id,
            'sucursal_id' => $branch->id,
            'stock' => 8,
            'version' => 2,
        ]);

        $this->assertDatabaseHas('material_stock_movimiento', [
            'material_id' => $material->id,
            'sucursal_id' => $branch->id,
            'tipo' => 'ajuste',
            'cantidad' => 3,
            'stock_anterior' => 5,
            'stock_nuevo' => 8,
            'motivo' => 'Merma corregida',
            'usuario_id' => $user->id,
        ]);

        $audit = BitacoraEntry::query()
            ->where('entidad', 'material_didactico')
            ->where('entidad_id', $material->id)
            ->where('accion', 'AJUSTAR_STOCK')
            ->sole();

        $this->assertSame($user->id, $audit->usuario_id);
        $this->assertSame($branch->id, $audit->sucursal_id);
        $this->assertSame(8, $audit->datos_nuevos['stock']['stock']);
    }

    public function test_adjust_stock_rejects_same_value_negative_and_concurrency(): void
    {
        $branch = $this->branch();
        $material = $this->material();
        $this->stock($material, $branch, 5, 1);
        $this->actingAsSuperadmin();

        $this->postJson("/api/inventario/materiales/{$material->id}/stock", $this->stockPayload($branch, [
            'stock_nuevo' => 5,
        ]))->assertStatus(409)->assertJsonPath('code', 'STOCK_SIN_CAMBIOS');

        $this->postJson("/api/inventario/materiales/{$material->id}/stock", $this->stockPayload($branch, [
            'stock_nuevo' => -1,
        ]))->assertStatus(422)->assertJsonValidationErrors('stock_nuevo');

        $this->postJson("/api/inventario/materiales/{$material->id}/stock", $this->stockPayload($branch, [
            'stock_nuevo' => 9,
            'version' => 99,
        ]))->assertStatus(409)->assertJsonPath('code', 'MATERIAL_VERSION_CONFLICTO');
    }

    public function test_adjust_stock_creates_missing_branch_row(): void
    {
        $branch = $this->branch();
        $material = $this->material();
        $this->actingAsSuperadmin();

        $this->postJson("/api/inventario/materiales/{$material->id}/stock", $this->stockPayload($branch, [
            'stock_nuevo' => 4,
            'version' => 1,
        ]))
            ->assertOk()
            ->assertJsonPath('data.stock.stock_anterior', 0)
            ->assertJsonPath('data.stock.stock_nuevo', 4);

        $this->assertDatabaseHas('material_stock_sucursal', [
            'material_id' => $material->id,
            'sucursal_id' => $branch->id,
            'stock' => 4,
            'version' => 2,
        ]);
    }

    public function test_movements_are_scoped_and_paginated(): void
    {
        $branch = $this->branch();
        $material = $this->material();
        $user = $this->actingAsSuperadmin();

        MaterialStockMovimiento::factory()->create([
            'material_id' => $material->id,
            'sucursal_id' => $branch->id,
            'usuario_id' => $user->id,
            'tipo' => 'ajuste',
            'cantidad' => 2,
            'stock_anterior' => 0,
            'stock_nuevo' => 2,
            'motivo' => 'Uno',
        ]);
        MaterialStockMovimiento::factory()->create([
            'material_id' => $material->id,
            'sucursal_id' => $branch->id,
            'usuario_id' => $user->id,
            'tipo' => 'ajuste',
            'cantidad' => 3,
            'stock_anterior' => 2,
            'stock_nuevo' => 5,
            'motivo' => 'Dos',
        ]);

        $this->getJson("/api/inventario/materiales/{$material->id}/stock/movimientos?per_page=1")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('meta.total', 2);

        $this->getJson("/api/inventario/materiales/{$material->id}/stock/movimientos?per_page=1&page=2")
            ->assertOk()
            ->assertJsonPath('data.0.motivo', 'Uno');
    }

    public function test_stock_scope_is_enforced(): void
    {
        $branch = $this->branch();
        $otherBranch = $this->branch();
        $material = $this->material();
        $this->stock($material, $branch, 5);

        $user = $this->actingAsRole('administracion');
        $this->fakeAccessFor($user, [$branch->id]);

        $this->postJson("/api/inventario/materiales/{$material->id}/stock", $this->stockPayload($otherBranch, [
            'stock_nuevo' => 8,
        ]))->assertForbidden();

        $this->getJson("/api/inventario/materiales/{$material->id}/stock/movimientos?sucursal_id={$otherBranch->id}")
            ->assertForbidden();
    }
}
