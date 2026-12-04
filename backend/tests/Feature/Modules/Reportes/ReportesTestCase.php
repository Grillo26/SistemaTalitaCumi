<?php

namespace Tests\Feature\Modules\Reportes;

use Illuminate\Support\Facades\DB;
use Tests\Feature\Modules\Pagos\CajaTestCase;

/**
 * Base de pruebas del módulo 09.1. Reutiliza el escenario de pagos y la fecha
 * fija 2026-11-25.
 */
abstract class ReportesTestCase extends CajaTestCase
{
    private int $paqueteSecuencia = 0;

    /**
     * @return array<string, mixed>
     */
    protected function escenarioReporte(string $role = 'administracion'): array
    {
        $escenario = $this->escenarioPaquete($role);
        $escenario['sala'] = $this->sala($escenario['branch']);

        return $escenario;
    }

    /**
     * @param  array<string, mixed>  $escenario
     * @param  array<string, mixed>  $overrides
     */
    protected function inscripcionFila(array $escenario, array $overrides = []): int
    {
        $salaId = $overrides['sala_id'] ?? $this->sala($escenario['branch'])->id;

        return (int) DB::table('inscripcion_sala')->insertGetId(array_merge([
            'paciente_id' => $escenario['paciente']->id,
            'tutor_responsable_id' => $escenario['tutor']->id,
            'sala_id' => $salaId,
            'sucursal_id' => $escenario['branch']->id,
            'servicio_id' => $escenario['servicio']->id,
            'tarifa_id' => $escenario['tarifa']->id,
            'categoria_tarifa_id' => $escenario['categoria']->id,
            'fecha_inicio' => '2026-11-24',
            'fecha_fin' => '2026-12-23',
            'monto_esperado' => '1000.00',
            'estado' => 'activa',
            'created_at' => now(),
            'updated_at' => now(),
        ], $overrides));
    }

    /**
     * Inserta una anulación consistente para el reporte.
     *
     * @param  array<string, mixed>  $escenario
     * @param  array<string, mixed>  $overrides
     */
    protected function anulacionFila(
        array $escenario,
        int $pagoId,
        string $monto,
        string $fecha = '2026-11-25',
        array $overrides = [],
    ): int {
        $motivo = DB::table('motivo_anulacion')->where('codigo', 'error_monto')->first();

        return (int) DB::table('pago_anulacion')->insertGetId(array_merge([
            'pago_id' => $pagoId,
            'sucursal_id' => $escenario['branch']->id,
            'paciente_id' => $escenario['paciente']->id,
            'paciente_codigo_snapshot' => $escenario['paciente']->codigo,
            'motivo_id' => $motivo->id,
            'motivo_codigo_snapshot' => $motivo->codigo,
            'motivo_nombre_snapshot' => $motivo->nombre,
            'observaciones' => null,
            'usuario_id' => $escenario['user']->id,
            'usuario_nombre_snapshot' => $escenario['user']->name,
            'anulado_en' => $fecha.' 10:00:00',
            'fecha_imputacion' => $fecha,
            'es_ajuste' => false,
            'caja_id' => null,
            'caja_estado_snapshot' => 'sin_caja',
            'saldo_antes' => $monto,
            'saldo_despues' => '0.00',
            'created_at' => now(),
        ], $overrides));
    }

    /**
     * @param  array<string, mixed>  $escenario
     * @param  array<string, mixed>  $overrides
     */
    protected function pagoPaquete(
        array $escenario,
        string $monto,
        string $medio = 'efectivo',
        string $fecha = '2026-11-25',
        array $overrides = [],
    ): int {
        $this->paqueteSecuencia++;
        $inicio = (new \DateTimeImmutable('2020-01-01'))
            ->modify('+'.($this->paqueteSecuencia * 60).' days')
            ->format('Y-m-d');
        $fin = (new \DateTimeImmutable($inicio))
            ->modify('+30 days')
            ->format('Y-m-d');

        $paqueteId = $this->paqueteFila($escenario, [
            'fecha_inicio' => $inicio,
            'fecha_fin' => $fin,
            'monto_esperado' => $monto,
        ]);

        return $this->pagoFila(
            $escenario['branch']->id,
            $escenario['paciente']->id,
            $escenario['tutor']->id,
            $escenario['user']->id,
            array_merge([
                'paquete_sesiones_id' => $paqueteId,
                'monto' => $monto,
                'monto_esperado_snapshot' => $monto,
                'medio_pago' => $medio,
                'fecha_pago' => $fecha,
            ], $overrides),
        );
    }
}
