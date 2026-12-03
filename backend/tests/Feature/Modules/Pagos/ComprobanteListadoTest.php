<?php

namespace Tests\Feature\Modules\Pagos;

use App\Modules\Pagos\Models\Comprobante;

final class ComprobanteListadoTest extends PagosTestCase
{
    public function test_admin_lists_comprobantes_and_reception_is_denied(): void
    {
        $escenario = $this->escenarioPaquete('recepcion');
        $this->usarEntidadesFake();
        $paquete = $this->paqueteFila($escenario);
        $this->registrar($paquete, [$this->efectivo('100')])->assertCreated();

        $this->usuarioAdministracion($escenario);

        $this->getJson('/api/pagos/comprobantes')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.tipo', 'pago')
            ->assertJsonPath('can.list', true);

        $this->actingAsRole('recepcion');

        $this->getJson('/api/pagos/comprobantes')
            ->assertForbidden()
            ->assertJsonPath('code', 'FORBIDDEN');
    }

    public function test_reception_searches_by_number_with_or_without_prefix_and_zeros(): void
    {
        $escenario = $this->escenarioPaquete('recepcion');
        $this->usarEntidadesFake();
        $paquete = $this->paqueteFila($escenario);
        $this->registrar($paquete, [$this->efectivo('100')])->assertCreated();
        $comprobante = Comprobante::query()->firstOrFail();

        foreach ([$comprobante->numero_correlativo, $comprobante->numero_visible, '1', 'TC-000001', 'tc-000001'] as $termino) {
            $this->getJson('/api/pagos/comprobantes/buscar?numero='.urlencode($termino))
                ->assertOk()
                ->assertJsonCount(1, 'data')
                ->assertJsonPath('data.0.id', $comprobante->id);
        }
    }

    public function test_delete_is_always_409_and_detail_is_scoped(): void
    {
        $escenario = $this->escenarioPaquete('recepcion');
        $this->usarEntidadesFake();
        $paquete = $this->paqueteFila($escenario);
        $this->registrar($paquete, [$this->efectivo('100')])->assertCreated();
        $comprobante = Comprobante::query()->firstOrFail();

        $otra = $this->branch();
        $otro = $this->actingAsRole('recepcion');
        $this->withBranch($otro, $otra);

        $this->getJson("/api/pagos/comprobantes/{$comprobante->id}")
            ->assertNotFound();

        $this->actingAsRole('recepcion');
        $this->deleteJson("/api/pagos/comprobantes/{$comprobante->id}")
            ->assertStatus(409)
            ->assertJsonPath('code', 'COMPROBANTE_DELETE_NOT_ALLOWED');

        $this->assertSame(1, Comprobante::query()->count());
    }

    public function test_filters_by_type_and_state(): void
    {
        $escenario = $this->escenarioPaquete('recepcion');
        $this->usarEntidadesFake();
        $paquete = $this->paqueteFila($escenario);
        $this->registrar($paquete, [$this->efectivo('100')])->assertCreated();

        $this->usuarioAdministracion($escenario);

        $this->getJson('/api/pagos/comprobantes?tipo=pago&estado=vigente')
            ->assertOk()
            ->assertJsonCount(1, 'data');

        $this->getJson('/api/pagos/comprobantes?tipo=anulacion')
            ->assertOk()
            ->assertJsonCount(0, 'data');
    }
}
