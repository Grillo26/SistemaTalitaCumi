<?php

namespace Tests\Feature\Modules\Inventario\Ventas;

/**
 * [10.3/RF-007, RF-008, RF-015, CA-010]
 */
final class VentaListadoTest extends VentasTestCase
{
    public function test_listing_filters_by_branch_patient_material_period_status_and_search(): void
    {
        $escenario = $this->escenarioVenta('administracion');
        $segundoMaterial = $this->material(['precio' => '12.00']);
        $this->stock($segundoMaterial, $escenario['branch'], 5);

        $primera = (int) $this->registrarVenta($escenario, ['comprador_nombre' => 'ZZBuscador'])
            ->assertCreated()
            ->json('data.id');

        $segunda = (int) $this->registrarVenta($escenario, [
            'comprador_nombre' => 'Luis Rojas',
            'items' => [['material_id' => $segundoMaterial->id, 'cantidad' => 1]],
        ])->assertCreated()->json('data.id');

        $otro = $this->pacienteConTutor($escenario['branch']);
        $tercera = (int) $this->registrarVenta($escenario, [
            'paciente_id' => $otro['paciente']->id,
            'tutor_id' => $otro['tutor']->id,
        ])->assertCreated()->json('data.id');

        $this->anularVenta($tercera, 'devolucion_material')->assertCreated();

        $this->getJson('/api/inventario/ventas?sucursal_id='.$escenario['branch']->id)
            ->assertOk()
            ->assertJsonCount(3, 'data')
            ->assertJsonPath('resumen.total', 3)
            ->assertJsonPath('resumen.pagadas', 2)
            ->assertJsonPath('resumen.anuladas', 1)
            ->assertJsonPath('resumen.monto_pagado', '63.00')
            ->assertJsonPath('resumen.monto_anulado', '51.00');

        $this->getJson('/api/inventario/ventas?paciente_id='.$otro['paciente']->id)
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $tercera)
            ->assertJsonPath('data.0.estado', 'anulada');

        $this->getJson('/api/inventario/ventas?material_id='.$segundoMaterial->id)
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $segunda);

        $this->getJson('/api/inventario/ventas?estado=pagada')
            ->assertOk()
            ->assertJsonCount(2, 'data');

        $this->getJson('/api/inventario/ventas?search=ZZBuscador')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $primera);

        $hoy = now()->toDateString();
        $this->getJson('/api/inventario/ventas?periodo_desde='.$hoy.'&periodo_hasta='.$hoy)
            ->assertOk()
            ->assertJsonCount(3, 'data');

        $this->getJson('/api/inventario/ventas?periodo_desde=2020-01-01&periodo_hasta=2020-01-31')
            ->assertOk()
            ->assertJsonCount(0, 'data');
    }

    public function test_detail_shows_items_payment_and_annulment_state(): void
    {
        $escenario = $this->escenarioVenta('administracion');
        $ventaId = (int) $this->registrarVenta($escenario, [
            'comprador_nombre' => 'María Pérez',
        ])->assertCreated()->json('data.id');

        $this->getJson('/api/inventario/ventas/'.$ventaId)
            ->assertOk()
            ->assertJsonPath('data.id', $ventaId)
            ->assertJsonPath('data.comprador_nombre', 'María Pérez')
            ->assertJsonPath('data.detalles.0.material_id', $escenario['material']->id)
            ->assertJsonPath('data.detalles.0.cantidad', 2)
            ->assertJsonPath('data.pago.medio_pago', 'efectivo')
            ->assertJsonPath('data.anulacion', null)
            ->assertJsonPath('data.can.annul', true);
    }

    public function test_options_expose_branches_media_statuses_and_annulment_motives(): void
    {
        $escenario = $this->escenarioVenta('administracion');
        $this->registrarVenta($escenario)->assertCreated();

        $data = $this->getJson('/api/inventario/ventas/opciones')
            ->assertOk()
            ->json('data');

        $this->assertSame([$escenario['branch']->id], array_column($data['sucursales'], 'id'));
        $this->assertSame([$escenario['paciente']->id], array_column($data['pacientes'], 'id'));
        $this->assertSame([$escenario['material']->id], array_column($data['materiales'], 'id'));
        $this->assertSame(['efectivo', 'qr'], array_column($data['medios_pago'], 'codigo'));
        $this->assertContains('pagada', array_column($data['estados'], 'value'));
        $this->assertContains('anulada', array_column($data['estados'], 'value'));
        $this->assertContains('devolucion_material', array_column($data['motivos_anulacion'], 'codigo'));
    }

    public function test_delete_is_rejected_and_the_sale_is_preserved(): void
    {
        $escenario = $this->escenarioVenta('administracion');
        $ventaId = (int) $this->registrarVenta($escenario)->assertCreated()->json('data.id');

        $this->deleteJson('/api/inventario/ventas/'.$ventaId)
            ->assertStatus(409)
            ->assertJsonPath('code', 'VENTA_DELETE_NOT_ALLOWED');

        $this->assertNotNull($this->venta($ventaId));
    }
}
