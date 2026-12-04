<?php

namespace Tests\Feature\Modules\Inventario;

use App\Modules\Inventario\Models\BitacoraEntry;
use App\Modules\Inventario\Models\ConteoInventario;

final class BajaTest extends InventarioTestCase
{
    public function test_write_off_requires_reason_and_records_history(): void
    {
        $branch = $this->branch();
        $articulo = $this->articulo($branch, [
            'cantidad' => 3,
            'estado' => 'danado',
            'version' => 1,
        ]);
        $user = $this->actingAsSuperadmin();

        $this->postJson("/api/inventario/general/articulos/{$articulo->id}/baja", $this->bajaPayload())
            ->assertOk()
            ->assertJsonPath('data.articulo.estado', 'de_baja')
            ->assertJsonPath('data.articulo.cantidad', 0)
            ->assertJsonPath('data.articulo.version', 2)
            ->assertJsonPath('data.conteo.tipo', 'baja')
            ->assertJsonPath('data.conteo.motivo', 'Artículo dañado sin reparación posible');

        $this->assertDatabaseHas('inventario_general', [
            'id' => $articulo->id,
            'cantidad' => 0,
            'estado' => 'de_baja',
            'version' => 2,
        ]);

        $this->assertDatabaseHas('inventario_conteo', [
            'articulo_id' => $articulo->id,
            'cantidad' => 0,
            'estado' => 'de_baja',
            'motivo' => 'Artículo dañado sin reparación posible',
            'usuario_id' => $user->id,
        ]);

        $audit = BitacoraEntry::query()
            ->where('entidad', 'inventario_general')
            ->where('entidad_id', $articulo->id)
            ->where('accion', 'BAJA')
            ->sole();

        $this->assertSame('Artículo dañado sin reparación posible', $audit->motivo);
        $this->assertSame($user->id, $audit->usuario_id);
    }

    public function test_write_off_requires_reason_and_cannot_be_repeated(): void
    {
        $branch = $this->branch();
        $articulo = $this->articulo($branch, ['version' => 1]);
        $this->actingAsSuperadmin();

        $this->postJson("/api/inventario/general/articulos/{$articulo->id}/baja", [
            'motivo' => '',
            'version' => 1,
        ])->assertStatus(422)->assertJsonValidationErrors('motivo');

        $this->postJson("/api/inventario/general/articulos/{$articulo->id}/baja", $this->bajaPayload())
            ->assertOk();

        $this->postJson("/api/inventario/general/articulos/{$articulo->id}/baja", $this->bajaPayload([
            'version' => 2,
            'motivo' => 'Segunda baja',
        ]))
            ->assertStatus(409)
            ->assertJsonPath('code', 'ARTICULO_YA_DE_BAJA');
    }

    public function test_write_off_blocks_edits_and_new_counts(): void
    {
        $branch = $this->branch();
        $articulo = $this->articulo($branch, ['version' => 1]);
        $this->actingAsSuperadmin();

        $this->postJson("/api/inventario/general/articulos/{$articulo->id}/baja", $this->bajaPayload())
            ->assertOk();

        $this->patchJson("/api/inventario/general/articulos/{$articulo->id}", [
            'nombre' => 'Otro nombre',
            'categoria_id' => $this->categoria()->id,
            'version' => 2,
        ])->assertStatus(409)->assertJsonPath('code', 'ARTICULO_DE_BAJA');

        $this->postJson("/api/inventario/general/articulos/{$articulo->id}/conteos", $this->conteoPayload([
            'version' => 2,
        ]))->assertStatus(409)->assertJsonPath('code', 'ARTICULO_DE_BAJA');

        $this->assertSame(1, ConteoInventario::query()->where('articulo_id', $articulo->id)->count());
    }
}
