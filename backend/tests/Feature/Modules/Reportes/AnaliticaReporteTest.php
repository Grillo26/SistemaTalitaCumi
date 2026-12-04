<?php

namespace Tests\Feature\Modules\Reportes;

use App\Modules\AgendaTurnos\Enums\EstadoTurno;
use App\Modules\AgendaTurnos\Models\Turno;
use App\Modules\InscripcionesAtenciones\Models\PaqueteSesiones;
use App\Modules\Reportes\Support\Analitica\AnaliticaPermission;
use Illuminate\Support\Facades\DB;

/**
 * [09.4/RF-001, RF-002, RF-003, RF-004, RF-005, RF-006, RF-007, RF-008,
 * RF-009, RF-010, RF-012, RF-013]
 */
final class AnaliticaReporteTest extends ReportesTestCase
{
    public function test_service_report_aggregates_income_inscriptions_and_sessions(): void
    {
        $escenario = $this->escenarioReporte('administracion');
        $servicio2 = $this->servicioTerapia(['nombre' => 'Servicio secundario']);

        $paquete1 = $this->paqueteAlerta($escenario, [
            'fecha_inicio' => '2026-11-01',
            'fecha_fin' => '2026-11-30',
            'servicio_id' => $escenario['servicio']->id,
            'profesional_id' => $escenario['profesional']->id,
            'monto_esperado' => '1000.00',
        ]);

        $paquete2 = $this->paqueteAlerta($escenario, [
            'fecha_inicio' => '2026-11-01',
            'fecha_fin' => '2026-11-30',
            'servicio_id' => $servicio2->id,
            'monto_esperado' => '300.00',
        ]);

        $this->inscripcionAlerta($escenario, [
            'fecha_inicio' => '2026-11-03',
            'fecha_fin' => '2026-11-30',
            'servicio_id' => $escenario['servicio']->id,
            'monto_esperado' => '500.00',
        ]);

        $pago1 = $this->pagoEntidad($escenario, 'paquete_sesiones', $paquete1, '1000.00', '2026-11-10');
        $this->pagoEntidad($escenario, 'paquete_sesiones', $paquete2, '300.00', '2026-11-10');
        $this->pagoEntidad($escenario, 'inscripcion_sala', $this->ultimaInscripcion(), '500.00', '2026-11-10');

        $this->anulacionFila($escenario, $pago1, '200.00', '2026-11-20');

        foreach ([
            ['2026-11-10', EstadoTurno::ASISTIO],
            ['2026-11-11', EstadoTurno::ASISTIO],
            ['2026-11-12', EstadoTurno::FALTO],
            ['2026-11-13', EstadoTurno::CANCELADO],
        ] as [$fecha, $estado]) {
            $this->turno($paquete1, $fecha, $estado);
        }

        $response = $this->getJson(
            '/api/reportes/analitica?agrupacion=servicio&sucursal_id='.$escenario['branch']->id.
            '&periodo_desde=2026-11-01&periodo_hasta=2026-11-30',
        );

        $response->assertOk()
            ->assertJsonPath('agrupacion', 'servicio')
            ->assertJsonPath('periodo.desde', '2026-11-01')
            ->assertJsonPath('resumen.inscripciones', 3)
            ->assertJsonPath('resumen.ingresos_netos', '800.00')
            ->assertJsonPath('resumen.sesiones_programadas', 4)
            ->assertJsonPath('resumen.sesiones_atendidas', 2)
            ->assertJsonPath('resumen.sesiones_faltadas', 1)
            ->assertJsonPath('resumen.sesiones_canceladas', 1)
            ->assertJsonPath('resumen.porcentaje_asistencia', 66.67);

        $filas = collect($response->json('filas'))->keyBy('etiqueta');

        $this->assertSame('1500.00', $filas[$escenario['servicio']->nombre]['ingresos_brutos']);
        $this->assertSame('1000.00', $filas[$escenario['servicio']->nombre]['anulaciones']);
        $this->assertSame('500.00', $filas[$escenario['servicio']->nombre]['ingresos_netos']);
        $this->assertSame(2, $filas[$escenario['servicio']->nombre]['inscripciones']);
        $this->assertSame('300.00', $filas[$servicio2->nombre]['ingresos_netos']);
        $this->assertSame(1, $filas[$servicio2->nombre]['inscripciones']);
    }

    public function test_professional_report_groups_unattributed_income(): void
    {
        $escenario = $this->escenarioReporte('administracion');
        $servicio2 = $this->servicioTerapia(['nombre' => 'Servicio del segundo profesional']);
        $profesional2 = $this->profesionalEnSucursal($escenario['branch']->id, [
            'nombre_completo' => 'Profesional Dos',
        ]);

        $paquete1 = $this->paqueteAlerta($escenario, [
            'fecha_inicio' => '2026-11-01',
            'fecha_fin' => '2026-11-30',
            'profesional_id' => $escenario['profesional']->id,
            'monto_esperado' => '1000.00',
        ]);

        $paquete2 = $this->paqueteAlerta($escenario, [
            'fecha_inicio' => '2026-12-01',
            'fecha_fin' => '2026-12-31',
            'servicio_id' => $servicio2->id,
            'profesional_id' => $profesional2->id,
            'monto_esperado' => '300.00',
        ]);

        $this->pagoEntidad($escenario, 'paquete_sesiones', $paquete1, '1000.00', '2026-11-10');
        $this->pagoEntidad($escenario, 'paquete_sesiones', $paquete2, '300.00', '2026-11-10');

        $this->inscripcionAlerta($escenario, [
            'fecha_inicio' => '2026-11-03',
            'fecha_fin' => '2026-11-30',
            'monto_esperado' => '500.00',
        ]);
        $this->pagoEntidad($escenario, 'inscripcion_sala', $this->ultimaInscripcion(), '500.00', '2026-11-10');

        $this->turno($paquete1, '2026-11-10', EstadoTurno::ASISTIO);

        $response = $this->getJson(
            '/api/reportes/analitica?agrupacion=profesional&sucursal_id='.$escenario['branch']->id.
            '&periodo_desde=2026-11-01&periodo_hasta=2026-11-30',
        )->assertOk();

        $filas = collect($response->json('filas'))->keyBy('etiqueta');

        $this->assertSame('1000.00', $filas[$escenario['profesional']->nombre_completo]['ingresos_netos']);
        $this->assertSame('300.00', $filas[$profesional2->nombre_completo]['ingresos_netos']);
        $this->assertSame('500.00', $filas['Sin profesional']['ingresos_netos']);
        $this->assertSame(1, $filas[$escenario['profesional']->nombre_completo]['sesiones_atendidas']);
    }

    public function test_branch_report_respects_scope(): void
    {
        $escenario = $this->escenarioReporte('administracion');
        $otra = $this->branch();
        $pacienteOtra = $this->paciente($otra);
        $tutorOtra = $this->tutor($otra);
        $this->asociarTutor($pacienteOtra, $tutorOtra);

        $this->paqueteAlerta($escenario, [
            'fecha_inicio' => '2026-11-01',
            'fecha_fin' => '2026-11-30',
            'monto_esperado' => '0.00',
        ]);

        $this->paqueteAlerta([
            ...$escenario,
            'branch' => $otra,
            'paciente' => $pacienteOtra,
            'tutor' => $tutorOtra,
        ], [
            'fecha_inicio' => '2026-11-01',
            'fecha_fin' => '2026-11-30',
            'monto_esperado' => '0.00',
        ]);

        $response = $this->getJson(
            '/api/reportes/analitica?agrupacion=sucursal'.
            '&periodo_desde=2026-11-01&periodo_hasta=2026-11-30',
        )->assertOk();

        $this->assertCount(1, $response->json('filas'));
        $this->assertSame($escenario['branch']->id, $response->json('filas.0.clave'));

        $this->getJson(
            '/api/reportes/analitica?agrupacion=sucursal&sucursal_id='.$otra->id.
            '&periodo_desde=2026-11-01&periodo_hasta=2026-11-30',
        )->assertStatus(403);
    }

    public function test_period_comparison_returns_absolute_and_percentage_variation(): void
    {
        $escenario = $this->escenarioReporte('administracion');
        $paquete = $this->paqueteAlerta($escenario, [
            'fecha_inicio' => '2026-10-01',
            'fecha_fin' => '2027-01-31',
            'monto_esperado' => '1000.00',
        ]);

        $this->pagoEntidad($escenario, 'paquete_sesiones', $paquete, '1000.00', '2026-11-10');
        $this->pagoEntidad($escenario, 'paquete_sesiones', $paquete, '500.00', '2026-10-10');

        $response = $this->getJson(
            '/api/reportes/analitica?agrupacion=servicio&sucursal_id='.$escenario['branch']->id.
            '&periodo_desde=2026-11-01&periodo_hasta=2026-11-30'.
            '&comparar=1&comparar_desde=2026-10-01&comparar_hasta=2026-10-31',
        )->assertOk()
            ->assertJsonPath('comparacion.desde', '2026-10-01')
            ->assertJsonPath('resumen.ingresos_netos', '1000.00')
            ->assertJsonPath('resumen_anterior.ingresos_netos', '500.00')
            ->assertJsonPath('comparacion_resumen.variacion.ingresos_netos.absoluta', '500.00')
            ->assertJsonPath('comparacion_resumen.variacion.ingresos_netos.porcentaje', 100);

        $fila = $response->json('filas.0');
        $this->assertSame('1000.00', $fila['ingresos_netos']);
        $this->assertSame('500.00', $fila['comparacion']['anterior']['ingresos_netos']);
        $this->assertSame('500.00', $fila['comparacion']['variacion']['ingresos_netos']['absoluta']);
        $this->assertSame(100, $fila['comparacion']['variacion']['ingresos_netos']['porcentaje']);
    }

    public function test_filters_by_service_and_professional(): void
    {
        $escenario = $this->escenarioReporte('administracion');
        $servicio2 = $this->servicioTerapia(['nombre' => 'Servicio filtrado']);
        $profesional2 = $this->profesionalEnSucursal($escenario['branch']->id, [
            'nombre_completo' => 'Profesional Filtrado',
        ]);

        $paquete1 = $this->paqueteAlerta($escenario, [
            'fecha_inicio' => '2026-11-01',
            'fecha_fin' => '2026-11-30',
            'profesional_id' => $escenario['profesional']->id,
            'monto_esperado' => '100.00',
        ]);
        $paquete2 = $this->paqueteAlerta($escenario, [
            'fecha_inicio' => '2026-12-01',
            'fecha_fin' => '2026-12-31',
            'servicio_id' => $servicio2->id,
            'profesional_id' => $profesional2->id,
            'monto_esperado' => '200.00',
        ]);

        $this->pagoEntidad($escenario, 'paquete_sesiones', $paquete1, '100.00', '2026-11-10');
        $this->pagoEntidad($escenario, 'paquete_sesiones', $paquete2, '200.00', '2026-11-10');
        $this->turno($paquete1, '2026-11-10', EstadoTurno::ASISTIO);
        $this->turno($paquete2, '2026-11-11', EstadoTurno::FALTO);

        $this->getJson(
            '/api/reportes/analitica?agrupacion=servicio&sucursal_id='.$escenario['branch']->id.
            '&servicio_id='.$servicio2->id.
            '&periodo_desde=2026-11-01&periodo_hasta=2026-11-30',
        )
            ->assertOk()
            ->assertJsonCount(1, 'filas')
            ->assertJsonPath('filas.0.clave', $servicio2->id)
            ->assertJsonPath('filas.0.ingresos_netos', '200.00');

        $this->getJson(
            '/api/reportes/analitica?agrupacion=profesional&sucursal_id='.$escenario['branch']->id.
            '&profesional_id='.$escenario['profesional']->id.
            '&periodo_desde=2026-11-01&periodo_hasta=2026-11-30',
        )
            ->assertOk()
            ->assertJsonCount(1, 'filas')
            ->assertJsonPath('filas.0.clave', $escenario['profesional']->id);
    }

    public function test_options_and_permissions(): void
    {
        $escenario = $this->escenarioReporte('administracion');

        $response = $this->getJson(
            '/api/reportes/analitica/opciones?sucursal_id='.$escenario['branch']->id,
        )->assertOk()
            ->assertJsonPath('data.max_rango_dias', 366);

        $this->assertNotEmpty($response->json('data.servicios'));
        $this->assertNotEmpty($response->json('data.profesionales'));

        $this->assertTrue($escenario['user']->hasPermissionTo(AnaliticaPermission::VER));
        $this->assertTrue($escenario['user']->hasPermissionTo(AnaliticaPermission::EXPORTAR));

        $reception = $this->escenarioReporte('recepcion');

        $this->getJson(
            '/api/reportes/analitica?agrupacion=servicio&sucursal_id='.$reception['branch']->id.
            '&periodo_desde=2026-11-01&periodo_hasta=2026-11-30',
        )->assertStatus(403);
    }

    public function test_excel_and_pdf_exports_and_audit(): void
    {
        $escenario = $this->escenarioReporte('administracion');
        $paquete = $this->paqueteAlerta($escenario, [
            'fecha_inicio' => '2026-11-01',
            'fecha_fin' => '2026-11-30',
            'monto_esperado' => '1000.00',
        ]);
        $this->pagoEntidad($escenario, 'paquete_sesiones', $paquete, '1000.00', '2026-11-10');

        $csv = $this->get(
            '/api/reportes/analitica/exportar?formato=excel&agrupacion=servicio&sucursal_id='.
            $escenario['branch']->id.'&periodo_desde=2026-11-01&periodo_hasta=2026-11-30',
        )
            ->assertOk()
            ->assertHeader('Content-Type', 'text/csv; charset=UTF-8')
            ->streamedContent();

        $this->assertStringStartsWith("\xEF\xBB\xBF", $csv);
        $this->assertStringContainsString('Ingresos netos', $csv);

        $pdf = $this->get(
            '/api/reportes/analitica/exportar?formato=pdf&agrupacion=servicio&sucursal_id='.
            $escenario['branch']->id.'&periodo_desde=2026-11-01&periodo_hasta=2026-11-30',
        );

        $pdf->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', (string) $pdf->getContent());

        $auditoria = DB::table('bitacora')
            ->where('entidad', 'exportacion')
            ->where('accion', 'EXPORTAR')
            ->orderByDesc('id')
            ->first();

        $this->assertNotNull($auditoria);
        $this->assertSame(
            'reportes_analitica',
            json_decode((string) $auditoria->datos_nuevos, true)['recurso'],
        );
    }

    public function test_export_limit_is_enforced(): void
    {
        $escenario = $this->escenarioReporte('administracion');
        $this->paqueteAlerta($escenario, [
            'fecha_inicio' => '2026-11-01',
            'fecha_fin' => '2026-11-30',
            'monto_esperado' => '0.00',
        ]);

        config(['reportes.analitica.export_max_rows' => 0]);

        $this->getJson(
            '/api/reportes/analitica/exportar?formato=excel&agrupacion=servicio&sucursal_id='.
            $escenario['branch']->id.'&periodo_desde=2026-11-01&periodo_hasta=2026-11-30',
        )
            ->assertStatus(422)
            ->assertJsonPath('code', 'REPORTE_EXPORT_TOO_LARGE');
    }

    /**
     * @param  array<string, mixed>  $escenario
     * @param  array<string, mixed>  $overrides
     */
    private function paqueteAlerta(array $escenario, array $overrides = []): int
    {
        return $this->paqueteFila($escenario, $overrides);
    }

    /**
     * @param  array<string, mixed>  $escenario
     * @param  array<string, mixed>  $overrides
     */
    private function inscripcionAlerta(array $escenario, array $overrides = []): int
    {
        $this->ultimaInscripcionId = $this->inscripcionFila($escenario, $overrides);

        return $this->ultimaInscripcionId;
    }

    private int $ultimaInscripcionId = 0;

    private function ultimaInscripcion(): int
    {
        return $this->ultimaInscripcionId;
    }

    /**
     * @param  array<string, mixed>  $escenario
     */
    private function pagoEntidad(
        array $escenario,
        string $tipo,
        int $entidadId,
        string $monto,
        string $fecha,
    ): int {
        $datos = [
            'monto' => $monto,
            'monto_esperado_snapshot' => $monto,
            'fecha_pago' => $fecha,
            'estado' => 'vigente',
        ];

        if ($tipo === 'paquete_sesiones') {
            $datos['paquete_sesiones_id'] = $entidadId;
        } else {
            $datos['inscripcion_sala_id'] = $entidadId;
        }

        return $this->pagoFila(
            $escenario['branch']->id,
            $escenario['paciente']->id,
            $escenario['tutor']->id,
            $escenario['user']->id,
            $datos,
        );
    }

    private function turno(int $paqueteId, string $fecha, EstadoTurno $estado): void
    {
        $paquete = PaqueteSesiones::query()->findOrFail($paqueteId);

        Turno::factory()
            ->paraPaquete($paquete)
            ->paraFecha($fecha)
            ->estado($estado)
            ->create();
    }
}
