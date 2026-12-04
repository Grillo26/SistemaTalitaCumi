<?php

namespace Tests\Feature\Modules\Inventario\Materiales;

use App\Modules\Inventario\Models\BitacoraEntry;
use App\Modules\Inventario\Models\MaterialPrecioHistorial;

final class PrecioTest extends MaterialesTestCase
{
    public function test_update_price_records_history_and_audit(): void
    {
        $material = $this->material(['precio' => '50.00', 'version' => 1]);
        $user = $this->actingAsSuperadmin();

        $this->postJson("/api/inventario/materiales/{$material->id}/precio", $this->precioPayload([
            'precio' => '60.00',
            'motivo' => 'Inflación',
            'version' => 1,
        ]))
            ->assertOk()
            ->assertJsonPath('data.material.precio', '60.00')
            ->assertJsonPath('data.material.version', 2)
            ->assertJsonPath('data.historial.precio_anterior', '50.00')
            ->assertJsonPath('data.historial.precio_nuevo', '60.00')
            ->assertJsonPath('data.historial.motivo', 'Inflación');

        $this->assertDatabaseHas('material_didactico', [
            'id' => $material->id,
            'precio' => '60.00',
            'version' => 2,
        ]);

        $this->assertDatabaseHas('material_precio_historial', [
            'material_id' => $material->id,
            'precio_anterior' => '50.00',
            'precio_nuevo' => '60.00',
            'motivo' => 'Inflación',
            'usuario_id' => $user->id,
        ]);

        $audit = BitacoraEntry::query()
            ->where('entidad', 'material_didactico')
            ->where('entidad_id', $material->id)
            ->where('accion', 'CAMBIAR_PRECIO')
            ->sole();

        $this->assertSame($user->id, $audit->usuario_id);
        $this->assertSame('60.00', $audit->datos_nuevos['historial']['precio_nuevo']);
    }

    public function test_price_cannot_be_repeated_invalid_or_future(): void
    {
        $material = $this->material(['precio' => '50.00', 'version' => 1]);
        $this->actingAsSuperadmin();

        $this->postJson("/api/inventario/materiales/{$material->id}/precio", $this->precioPayload([
            'precio' => '50.00',
        ]))
            ->assertStatus(409)
            ->assertJsonPath('code', 'PRECIO_SIN_CAMBIOS');

        $this->postJson("/api/inventario/materiales/{$material->id}/precio", $this->precioPayload([
            'precio' => '0.00',
        ]))->assertStatus(422)->assertJsonValidationErrors('precio');

        $this->postJson("/api/inventario/materiales/{$material->id}/precio", $this->precioPayload([
            'precio' => '50.999',
        ]))->assertStatus(422)->assertJsonPath('code', 'PRECIO_MATERIAL_INVALIDO');

        $this->postJson("/api/inventario/materiales/{$material->id}/precio", $this->precioPayload([
            'vigente_desde' => now()->addDay()->toDateString(),
        ]))->assertStatus(422)->assertJsonValidationErrors('vigente_desde');

        $this->postJson("/api/inventario/materiales/{$material->id}/precio", $this->precioPayload([
            'version' => 99,
        ]))->assertStatus(409)->assertJsonPath('code', 'MATERIAL_VERSION_CONFLICTO');
    }

    public function test_price_update_is_allowed_with_sales_and_history_is_immutable(): void
    {
        $material = $this->material(['precio' => '50.00', 'version' => 1]);
        $this->fakeVentas(true);
        $this->actingAsSuperadmin();

        $this->postJson("/api/inventario/materiales/{$material->id}/precio", $this->precioPayload())
            ->assertOk();

        $historial = MaterialPrecioHistorial::query()->where('material_id', $material->id)->sole();
        $this->assertSame('50.00', (string) $historial->precio_anterior);
        $this->assertSame('30.00', (string) $historial->precio_nuevo);

        $this->getJson("/api/inventario/materiales/{$material->id}/precios")
            ->assertOk()
            ->assertJsonCount(1, 'data');
    }
}
