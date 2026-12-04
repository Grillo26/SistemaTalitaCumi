<?php

namespace Tests\Feature\Modules\Inventario;

use App\Modules\Inventario\Models\BitacoraEntry;
use App\Modules\Inventario\Models\ConteoInventario;

final class ConteoTest extends InventarioTestCase
{
    public function test_registering_a_count_updates_article_and_preserves_history(): void
    {
        $branch = $this->branch();
        $articulo = $this->articulo($branch, [
            'cantidad' => 5,
            'estado' => 'bueno',
            'ultimo_conteo' => now()->toDateString(),
            'version' => 1,
        ]);

        $user = $this->actingAsSuperadmin();

        $this->postJson("/api/inventario/general/articulos/{$articulo->id}/conteos", $this->conteoPayload([
            'cantidad' => 4,
            'estado' => 'regular',
            'observaciones' => 'Se encontró una unidad dañada',
        ]))
            ->assertCreated()
            ->assertJsonPath('data.articulo.cantidad', 4)
            ->assertJsonPath('data.articulo.estado', 'regular')
            ->assertJsonPath('data.articulo.version', 2)
            ->assertJsonPath('data.conteo.estado', 'regular')
            ->assertJsonPath('data.conteo.tipo', 'conteo');

        $this->assertDatabaseHas('inventario_general', [
            'id' => $articulo->id,
            'cantidad' => 4,
            'estado' => 'regular',
            'version' => 2,
        ]);

        $this->assertDatabaseHas('inventario_conteo', [
            'articulo_id' => $articulo->id,
            'cantidad' => 4,
            'estado' => 'regular',
            'observaciones' => 'Se encontró una unidad dañada',
            'usuario_id' => $user->id,
        ]);

        $audit = BitacoraEntry::query()
            ->where('entidad', 'inventario_general')
            ->where('entidad_id', $articulo->id)
            ->where('accion', 'REGISTRAR_CONTEO')
            ->sole();

        $this->assertSame($user->id, $audit->usuario_id);
        $this->assertSame(5, $audit->datos_anteriores['cantidad']);
        $this->assertSame(4, $audit->datos_nuevos['articulo']['cantidad']);
    }

    public function test_count_rejects_invalid_states_dates_and_concurrency(): void
    {
        $branch = $this->branch();
        $articulo = $this->articulo($branch, [
            'ultimo_conteo' => now()->toDateString(),
            'version' => 1,
        ]);
        $this->actingAsSuperadmin();

        $this->postJson("/api/inventario/general/articulos/{$articulo->id}/conteos", $this->conteoPayload([
            'estado' => 'de_baja',
        ]))->assertStatus(422)->assertJsonValidationErrors('estado');

        $this->postJson("/api/inventario/general/articulos/{$articulo->id}/conteos", $this->conteoPayload([
            'fecha' => now()->subDay()->toDateString(),
        ]))->assertStatus(422)->assertJsonPath('code', 'FECHA_CONTEO_INVALIDA');

        $this->postJson("/api/inventario/general/articulos/{$articulo->id}/conteos", $this->conteoPayload([
            'fecha' => now()->addDay()->toDateString(),
        ]))->assertStatus(422)->assertJsonValidationErrors('fecha');

        $this->postJson("/api/inventario/general/articulos/{$articulo->id}/conteos", $this->conteoPayload([
            'version' => 99,
        ]))->assertStatus(409)->assertJsonPath('code', 'INVENTARIO_VERSION_CONFLICTO');
    }

    public function test_count_after_baja_is_rejected(): void
    {
        $branch = $this->branch();
        $articulo = $this->articulo($branch, [
            'estado' => 'de_baja',
            'cantidad' => 0,
            'version' => 1,
        ]);
        $this->actingAsSuperadmin();

        $this->postJson("/api/inventario/general/articulos/{$articulo->id}/conteos", $this->conteoPayload())
            ->assertStatus(409)
            ->assertJsonPath('code', 'ARTICULO_DE_BAJA');
    }

    public function test_history_is_paginated_and_ordered_newest_first(): void
    {
        $branch = $this->branch();
        $user = $this->actingAsSuperadmin();
        $articulo = $this->articulo($branch);

        $viejo = ConteoInventario::factory()->create([
            'articulo_id' => $articulo->id,
            'usuario_id' => $user->id,
            'fecha' => now()->subDay()->toDateString(),
            'cantidad' => 2,
            'estado' => 'regular',
        ]);
        $nuevo = ConteoInventario::factory()->create([
            'articulo_id' => $articulo->id,
            'usuario_id' => $user->id,
            'fecha' => now()->toDateString(),
            'cantidad' => 4,
            'estado' => 'bueno',
        ]);

        $this->getJson("/api/inventario/general/articulos/{$articulo->id}/historial?per_page=1")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $nuevo->id)
            ->assertJsonPath('meta.total', 2);

        $this->getJson("/api/inventario/general/articulos/{$articulo->id}/historial?per_page=1&page=2")
            ->assertOk()
            ->assertJsonPath('data.0.id', $viejo->id);

        $this->getJson("/api/inventario/general/articulos/{$articulo->id}/historial")
            ->assertOk()
            ->assertJsonPath('data.0.usuario.id', $user->id);
    }
}
