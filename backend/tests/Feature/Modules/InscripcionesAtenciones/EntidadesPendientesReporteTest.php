<?php

namespace Tests\Feature\Modules\InscripcionesAtenciones;

use App\Modules\InscripcionesAtenciones\Contracts\EntidadesPendientesReporteContract;
use Tests\Feature\Modules\Reportes\ReportesTestCase;

final class EntidadesPendientesReporteTest extends ReportesTestCase
{
    public function test_returns_only_entities_starting_inside_the_period(): void
    {
        $escenario = $this->escenarioReporte('administracion');

        $this->inscripcionFila($escenario, [
            'fecha_inicio' => '2026-11-25',
            'monto_esperado' => '1000.00',
        ]);

        $this->paqueteFila($escenario, [
            'fecha_inicio' => '2026-11-26',
            'fecha_fin' => '2026-12-25',
            'monto_esperado' => '500.00',
        ]);

        $this->inscripcionFila($escenario, [
            'fecha_inicio' => '2026-12-01',
            'fecha_fin' => '2026-12-31',
            'monto_esperado' => '900.00',
        ]);

        $entidades = app(EntidadesPendientesReporteContract::class)->conInicioEn(
            [$escenario['branch']->id],
            '2026-11-25',
            '2026-11-30',
        );

        $this->assertCount(2, $entidades);

        $tipos = array_column($entidades, 'tipo_entidad');
        sort($tipos);

        $this->assertSame(['inscripcion_sala', 'paquete_sesiones'], $tipos);

        $nombres = array_column($entidades, 'paciente_nombre');
        $this->assertNotEmpty($nombres[0]);
    }

    public function test_empty_branch_list_returns_no_entities(): void
    {
        $entidades = app(EntidadesPendientesReporteContract::class)->conInicioEn(
            [],
            '2026-11-01',
            '2026-11-30',
        );

        $this->assertSame([], $entidades);
    }
}
