<?php

namespace Tests\Feature\Modules\Pagos;

use App\Modules\Pagos\Contracts\Caja\CajaOperativaContract;
use App\Modules\Pagos\Enums\EstadoCajaDia;
use App\Modules\Pagos\Models\Pago;
use Illuminate\Support\Facades\DB;

final class CajaGatePagoTest extends CajaTestCase
{
    public function test_payments_without_cash_are_allowed_and_marked_pending(): void
    {
        $escenario = $this->escenarioPaquete('recepcion');
        $this->usarEntidadesFake();
        $paquete = $this->paqueteFila($escenario);

        $pagoId = $this->pagoIdDe($this->registrar($paquete, [$this->efectivo('100')])->assertCreated());

        $this->getJson('/api/pagos')
            ->assertOk()
            ->assertJsonPath('data.0.pendiente_caja', true)
            ->assertJsonPath('data.0.caja_estado', null)
            ->assertJsonPath('data.0.caja_estado_label', 'Pendiente de caja');

        $this->getJson('/api/pagos/'.$pagoId)
            ->assertOk()
            ->assertJsonPath('data.pendiente_caja', true);

        $this->getJson('/api/pagos/entidades/paquete_sesiones/'.$paquete.'/historial')
            ->assertOk()
            ->assertJsonPath('data.pagos.0.pendiente_caja', true);
    }

    public function test_payment_with_open_cash_is_allowed_and_marked_open(): void
    {
        $escenario = $this->escenarioPaquete('recepcion');
        $this->usarEntidadesFake();
        $paquete = $this->paqueteFila($escenario);
        $this->abrirCaja($escenario)->assertCreated();

        $pagoId = $this->pagoIdDe($this->registrar($paquete, [$this->efectivo('100')])->assertCreated());

        $this->getJson('/api/pagos/'.$pagoId)
            ->assertOk()
            ->assertJsonPath('data.caja_estado', 'abierta')
            ->assertJsonPath('data.pendiente_caja', false);
    }

    public function test_ca007_closed_cash_blocks_new_payments(): void
    {
        $escenario = $this->escenarioPaquete('recepcion');
        $this->usarEntidadesFake();
        $paquete = $this->paqueteFila($escenario);
        $this->abrirCaja($escenario)->assertCreated();
        $this->cerrarCaja($escenario, '200.00')->assertCreated();

        $antes = Pago::query()->count();

        $this->registrar($paquete, [$this->efectivo('100')])
            ->assertStatus(409)
            ->assertJsonPath('code', 'CASH_CLOSED')
            ->assertJsonPath('accion_sugerida', 'REABRIR_CAJA');

        $this->assertSame($antes, Pago::query()->count());
    }

    public function test_gate_contract_reports_derived_states(): void
    {
        $escenario = $this->escenarioCaja();
        $gate = app(CajaOperativaContract::class);

        $this->assertSame(EstadoCajaDia::SIN_CAJA, $gate->estado($escenario['branch']->id, '2026-11-25'));

        $this->abrirCaja($escenario)->assertCreated();
        $this->assertSame(EstadoCajaDia::ABIERTA, $gate->estado($escenario['branch']->id, '2026-11-25'));

        $this->cerrarCaja($escenario, '200.00')->assertCreated();
        $this->assertSame(EstadoCajaDia::CERRADA, $gate->estado($escenario['branch']->id, '2026-11-25'));
    }

    public function test_payment_gate_uses_a_shared_lock_in_postgresql(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            $this->markTestSkipped('La comprobación de bloqueo compartido requiere PostgreSQL.');
        }

        $escenario = $this->escenarioPaquete('recepcion');
        $this->usarEntidadesFake();
        $paquete = $this->paqueteFila($escenario);
        $this->abrirCaja($escenario)->assertCreated();

        $consultas = [];
        DB::listen(function ($query) use (&$consultas): void {
            $consultas[] = $query->sql;
        });

        $this->registrar($paquete, [$this->efectivo('100')])->assertCreated();

        $conBloqueo = collect($consultas)->contains(
            static fn (string $sql): bool => str_contains(mb_strtolower($sql), 'from "caja"')
                && str_contains(mb_strtolower($sql), 'for share'),
        );

        $this->assertTrue($conBloqueo, 'La compuerta de caja debe usar un bloqueo compartido.');
    }
}
