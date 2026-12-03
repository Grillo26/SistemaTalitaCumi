<?php

namespace Tests\Feature\Modules\Pagos;

use App\Modules\Pagos\Contracts\Anulaciones\AnulacionesReporteContract;
use App\Modules\Pagos\Contracts\Anulaciones\VentaMaterialAnulacionContract;
use LogicException;

/**
 * [08.04/RF-013] Contratos expuestos a 9.1 y stub explícito de 10.3.
 */
final class AnulacionContratosTest extends AnulacionTestCase
{
    public function test_report_contract_totals_annulments_for_9_1(): void
    {
        $escenario = $this->escenarioPaquete('administracion');
        $paquete = $this->paqueteFila($escenario);
        $pago = $this->pagoApi($escenario, $paquete, '100');
        $this->anular($pago, 'error_monto')->assertCreated();

        $reporte = app(AnulacionesReporteContract::class);
        $branchId = $escenario['branch']->id;

        $this->assertSame('100.00', $reporte->totalAnulado($branchId, '2026-11-25', '2026-11-25'));
        $this->assertSame([
            ['medio_pago' => 'efectivo', 'cantidad' => 1, 'monto' => '100.00'],
        ], $reporte->anulacionesPorMedio($branchId, '2026-11-25', '2026-11-25'));
        $this->assertSame('error_monto', $reporte->anulacionesPorMotivo($branchId, '2026-11-25', '2026-11-25')[0]['motivo_codigo']);
    }

    public function test_sale_of_materials_contract_is_a_fail_closed_stub(): void
    {
        $contrato = app(VentaMaterialAnulacionContract::class);

        $this->assertFalse($contrato->disponible());

        $this->expectException(LogicException::class);
        $contrato->registrarDevolucionPorAnulacion(1, 1, 'otro', null, 1);
    }
}
