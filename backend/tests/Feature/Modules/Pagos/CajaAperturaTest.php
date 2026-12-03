<?php

namespace Tests\Feature\Modules\Pagos;

use App\Modules\Pagos\Models\Caja;

final class CajaAperturaTest extends CajaTestCase
{
    public function test_caja_endpoints_require_an_authenticated_session(): void
    {
        $this->getJson('/api/pagos/caja/dia')->assertUnauthorized();
        $this->postJson('/api/pagos/caja/abrir', [])->assertUnauthorized();
        $this->getJson('/api/pagos/caja/cierres')->assertUnauthorized();
    }

    public function test_ca001_open_cash_with_initial_amount_and_audit(): void
    {
        $escenario = $this->escenarioCaja();

        $this->abrirCaja($escenario, '200.00')
            ->assertCreated()
            ->assertJsonPath('data.reutilizada', false)
            ->assertJsonPath('data.caja.fecha', '2026-11-25')
            ->assertJsonPath('data.caja.monto_inicial', '200.00')
            ->assertJsonPath('data.caja.estado', 'abierta')
            ->assertJsonPath('data.caja.version', 1);

        $this->assertDatabaseHas('caja', [
            'sucursal_id' => $escenario['branch']->id,
            'fecha' => '2026-11-25',
            'monto_inicial' => '200.00',
            'estado' => 'abierta',
        ]);

        $bitacora = $this->bitacoraCaja();
        $this->assertCount(1, $bitacora);
        $this->assertSame('ABRIR', $bitacora->first()->accion);
        $this->assertSame($escenario['user']->id, $bitacora->first()->usuario_id);
    }

    public function test_ca002_second_open_returns_the_existing_cash_without_duplicate(): void
    {
        $escenario = $this->escenarioCaja();

        $this->abrirCaja($escenario, '200')->assertCreated();
        $this->abrirCaja($escenario, '999')
            ->assertOk()
            ->assertJsonPath('data.reutilizada', true)
            ->assertJsonPath('data.caja.monto_inicial', '200.00');

        $this->assertSame(1, Caja::query()->count());
    }

    public function test_opening_a_closed_cash_requires_reopening(): void
    {
        $escenario = $this->escenarioCaja();
        $this->abrirCaja($escenario, '0')->assertCreated();
        $this->cerrarCaja($escenario, '0')->assertCreated();

        $this->abrirCaja($escenario, '50')
            ->assertStatus(409)
            ->assertJsonPath('code', 'CAJA_YA_CERRADA');
    }

    public function test_amount_rules_reject_negative_and_more_than_two_decimals(): void
    {
        $escenario = $this->escenarioCaja();

        $this->abrirCaja($escenario, '-1')
            ->assertStatus(422)
            ->assertJsonPath('code', 'CAJA_MONTO_INVALIDO');

        $this->abrirCaja($escenario, '10.999')
            ->assertStatus(422)
            ->assertJsonPath('code', 'CAJA_MONTO_INVALIDO');

        $this->abrirCaja($escenario, '10.5')->assertCreated();
    }

    public function test_opening_is_only_allowed_for_today(): void
    {
        $escenario = $this->escenarioCaja();

        $this->abrirCaja($escenario, '200', ['fecha' => '2026-11-24'])
            ->assertStatus(422)
            ->assertJsonPath('code', 'CAJA_FECHA_INVALIDA');
    }

    public function test_inactive_branch_cannot_open_cash(): void
    {
        $escenario = $this->escenarioCaja();
        $escenario['branch']->update(['activo' => false]);

        // UserBranchAccessContract es fail-closed y deja de listar la sucursal
        // inactiva; el bloqueo se expresa como 404 sin revelar la existencia.
        $this->abrirCaja($escenario)
            ->assertNotFound()
            ->assertJsonPath('code', 'CAJA_NOT_FOUND');
    }

    public function test_cash_of_another_branch_is_not_found(): void
    {
        $escenario = $this->escenarioCaja();
        $ajena = $this->branch();

        $this->postJson('/api/pagos/caja/abrir', [
            'sucursal_id' => $ajena->id,
            'monto_inicial' => '100.00',
        ])->assertNotFound()->assertJsonPath('code', 'CAJA_NOT_FOUND');
    }

    public function test_day_without_cash_is_derived_and_shows_pending_payments(): void
    {
        $escenario = $this->escenarioCaja();

        $this->getJson('/api/pagos/caja/dia?sucursal_id='.$escenario['branch']->id.'&fecha=2026-11-25')
            ->assertOk()
            ->assertJsonPath('data.estado_dia', 'sin_caja')
            ->assertJsonPath('data.caja', null)
            ->assertJsonPath('data.puede_abrir', true)
            ->assertJsonPath('data.totales.esperado_efectivo', '0.00');
    }

    public function test_recepcion_cannot_reopen_or_export(): void
    {
        $escenario = $this->escenarioCaja('recepcion');
        $this->abrirCaja($escenario)->assertCreated();
        $this->cerrarCaja($escenario, '200')->assertCreated();

        $this->postJson('/api/pagos/caja/reabrir', [
            'sucursal_id' => $escenario['branch']->id,
            'fecha' => '2026-11-25',
            'version' => 2,
            'motivo' => 'Prueba',
        ])->assertForbidden()->assertJsonPath('code', 'FORBIDDEN');

        $this->getJson('/api/pagos/caja/cierres/1/exportar')
            ->assertForbidden();
    }
}
