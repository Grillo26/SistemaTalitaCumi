<?php

namespace Tests\Feature\Modules\Inventario\Ventas;

use App\Models\User;
use Laravel\Sanctum\Sanctum;

/**
 * [10.3/RF-014, RN-009]
 */
final class VentaAuthorizationTest extends VentasTestCase
{
    public function test_reception_can_view_and_register_sales(): void
    {
        $escenario = $this->escenarioVenta('recepcion');

        $this->getJson('/api/inventario/ventas')
            ->assertOk()
            ->assertJsonPath('can.view', true)
            ->assertJsonPath('can.create', true)
            ->assertJsonPath('can.annul', false)
            ->assertJsonPath('can.export', false);

        $this->registrarVenta($escenario)->assertCreated();
    }

    public function test_a_user_without_the_permission_cannot_access_sales(): void
    {
        $branch = $this->branch();
        $user = User::factory()->create();
        $this->fakeAccessFor($user, [$branch->id]);

        Sanctum::actingAs($user);

        $this->getJson('/api/inventario/ventas')->assertStatus(403);
        $this->getJson('/api/inventario/ventas/opciones')->assertStatus(403);
    }

    public function test_superadmin_has_all_sale_abilities(): void
    {
        $branch = $this->branch();
        $user = $this->actingAsRole('superadmin');
        $this->fakeAccessFor($user, [$branch->id]);

        $this->getJson('/api/inventario/ventas')
            ->assertOk()
            ->assertJsonPath('can.view', true)
            ->assertJsonPath('can.create', true)
            ->assertJsonPath('can.annul', true)
            ->assertJsonPath('can.export', true);
    }
}
