<?php

namespace Tests\Unit\Modules\Pagos;

use App\Modules\Pagos\Enums\EstadoCuota;
use App\Modules\Pagos\Exceptions\PlanCuotas\CuotaMontoExcedidoException;
use App\Modules\Pagos\Exceptions\PlanCuotas\CuotaNoEncontradaException;
use App\Modules\Pagos\Exceptions\PlanCuotas\CuotaPagoImputacionDuplicadaException;
use App\Modules\Pagos\Exceptions\PlanCuotas\CuotaPagoSumaInvalidaException;
use App\Modules\Pagos\Exceptions\PlanCuotas\CuotaYaAnuladaException;
use App\Modules\Pagos\Exceptions\PlanCuotas\PlanCuotasCantidadInvalidaException;
use App\Modules\Pagos\Exceptions\PlanCuotas\PlanCuotasFechaInvalidaException;
use App\Modules\Pagos\Exceptions\PlanCuotas\PlanCuotasMontoInvalidoException;
use App\Modules\Pagos\Exceptions\PlanCuotas\PlanCuotasSumaInvalidaException;
use App\Modules\Pagos\Models\Cuota;
use App\Modules\Pagos\Rules\PlanCuotas\CuotaEstadoRule;
use App\Modules\Pagos\Rules\PlanCuotas\CuotaPagoRule;
use App\Modules\Pagos\Rules\PlanCuotas\PlanCuotasRule;
use PHPUnit\Framework\TestCase;

/**
 * [08.05/RF-002, RF-003, RF-004, RF-005, RF-006, RN-002, RN-003, RN-004,
 * RN-008, CA-002, CA-003, CA-004]
 */
final class PlanCuotasRulesTest extends TestCase
{
    public function test_plan_rule_normalizes_amounts_and_numbers_quotas(): void
    {
        $cuotas = PlanCuotasRule::normalizar([
            ['monto' => '250', 'fecha_vencimiento' => '2026-12-01'],
            ['monto' => '250.5', 'fecha_vencimiento' => '2026-12-15'],
            ['monto' => '499.50', 'fecha_vencimiento' => '2027-01-01'],
        ], 12, '1000.00');

        $this->assertSame([
            ['numero' => 1, 'monto' => '250.00', 'fecha_vencimiento' => '2026-12-01'],
            ['numero' => 2, 'monto' => '250.50', 'fecha_vencimiento' => '2026-12-15'],
            ['numero' => 3, 'monto' => '499.50', 'fecha_vencimiento' => '2027-01-01'],
        ], $cuotas);

        $this->assertSame('1000.00', PlanCuotasRule::sumar($cuotas));
    }

    public function test_plan_rule_rejects_count_outside_the_configured_maximum(): void
    {
        $this->expectException(PlanCuotasCantidadInvalidaException::class);

        PlanCuotasRule::normalizar([], 12, '0.00');
    }

    public function test_plan_rule_rejects_more_than_the_maximum(): void
    {
        $cuotas = array_fill(0, 13, ['monto' => '10.00', 'fecha_vencimiento' => '2026-12-01']);

        $this->expectException(PlanCuotasCantidadInvalidaException::class);

        PlanCuotasRule::normalizar($cuotas, 12, '130.00');
    }

    public function test_plan_rule_rejects_invalid_amounts(): void
    {
        foreach (['0', '-10.00', '10.999', '1e3', '', 'abc', '10,50'] as $monto) {
            try {
                PlanCuotasRule::normalizar([
                    ['monto' => $monto, 'fecha_vencimiento' => '2026-12-01'],
                ], 12, '100.00');

                $this->fail('Se esperaba PlanCuotasMontoInvalidoException para '.var_export($monto, true));
            } catch (PlanCuotasMontoInvalidoException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function test_plan_rule_rejects_invalid_dates(): void
    {
        foreach (['2026-13-01', '2026-02-30', '01/12/2026', '2026-1-1', ''] as $fecha) {
            try {
                PlanCuotasRule::normalizar([
                    ['monto' => '100.00', 'fecha_vencimiento' => $fecha],
                ], 12, '100.00');

                $this->fail('Se esperaba PlanCuotasFechaInvalidaException para '.var_export($fecha, true));
            } catch (PlanCuotasFechaInvalidaException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function test_plan_rule_rejects_a_sum_that_does_not_match_the_balance(): void
    {
        try {
            PlanCuotasRule::normalizar([
                ['monto' => '300.00', 'fecha_vencimiento' => '2026-12-01'],
                ['monto' => '300.00', 'fecha_vencimiento' => '2026-12-15'],
            ], 12, '1000.00');

            $this->fail('Se esperaba PlanCuotasSumaInvalidaException.');
        } catch (PlanCuotasSumaInvalidaException $exception) {
            $this->assertStringContainsString('no coincide', $exception->getMessage());
        }

        $this->assertSame('600.00', PlanCuotasRule::sumar([
            ['monto' => '300.00'],
            ['monto' => '300.00'],
        ]));
    }

    public function test_quota_state_is_base_and_overdue_is_derived(): void
    {
        $this->assertSame(EstadoCuota::PENDIENTE, CuotaEstadoRule::base('100.00', '0.00'));
        $this->assertSame(EstadoCuota::PARCIAL, CuotaEstadoRule::base('100.00', '40.00'));
        $this->assertSame(EstadoCuota::PAGADA, CuotaEstadoRule::base('100.00', '100.00'));
        $this->assertSame(EstadoCuota::ANULADA, CuotaEstadoRule::base('100.00', '40.00', true));

        $this->assertSame('pendiente', CuotaEstadoRule::efectivo(EstadoCuota::PENDIENTE, '2026-12-01', '2026-11-25'));
        $this->assertSame('vencida', CuotaEstadoRule::efectivo(EstadoCuota::PENDIENTE, '2026-11-24', '2026-11-25'));
        $this->assertSame('vencida', CuotaEstadoRule::efectivo(EstadoCuota::PARCIAL, '2026-11-24', '2026-11-25'));
        $this->assertSame('pagada', CuotaEstadoRule::efectivo(EstadoCuota::PAGADA, '2026-11-24', '2026-11-25'));
        $this->assertSame('anulada', CuotaEstadoRule::efectivo(EstadoCuota::ANULADA, '2026-11-24', '2026-11-25'));
        $this->assertSame('Vencida', CuotaEstadoRule::label('vencida'));
    }

    public function test_days_until_due_date_are_signed(): void
    {
        $this->assertSame(3, CuotaEstadoRule::diasParaVencer('2026-11-28', '2026-11-25'));
        $this->assertSame(0, CuotaEstadoRule::diasParaVencer('2026-11-25', '2026-11-25'));
        $this->assertSame(-5, CuotaEstadoRule::diasParaVencer('2026-11-20', '2026-11-25'));
    }

    public function test_payment_rule_returns_quotas_and_amounts(): void
    {
        $primera = $this->cuota(1, '500.00', '0.00');
        $segunda = $this->cuota(2, '500.00', '100.00');

        $imputaciones = CuotaPagoRule::normalizar([
            ['cuota_id' => 1, 'monto' => '400'],
            ['cuota_id' => 2, 'monto' => '100.00'],
        ], [$primera, $segunda], '500.00');

        $this->assertCount(2, $imputaciones);
        $this->assertSame($primera, $imputaciones[0]['cuota']);
        $this->assertSame('400.00', $imputaciones[0]['monto']);
        $this->assertSame('100.00', $imputaciones[1]['monto']);
    }

    public function test_payment_rule_rejects_a_duplicated_quota(): void
    {
        $primera = $this->cuota(1, '500.00', '0.00');

        $this->expectException(CuotaPagoImputacionDuplicadaException::class);

        CuotaPagoRule::normalizar([
            ['cuota_id' => 1, 'monto' => '100.00'],
            ['cuota_id' => 1, 'monto' => '100.00'],
        ], [$primera], '200.00');
    }

    public function test_payment_rule_rejects_a_quota_from_another_plan(): void
    {
        $primera = $this->cuota(1, '500.00', '0.00');

        $this->expectException(CuotaNoEncontradaException::class);

        CuotaPagoRule::normalizar([
            ['cuota_id' => 99, 'monto' => '100.00'],
        ], [$primera], '100.00');
    }

    public function test_payment_rule_rejects_an_annulled_quota(): void
    {
        $primera = $this->cuota(1, '500.00', '0.00', EstadoCuota::ANULADA);

        $this->expectException(CuotaYaAnuladaException::class);

        CuotaPagoRule::normalizar([
            ['cuota_id' => 1, 'monto' => '100.00'],
        ], [$primera], '100.00');
    }

    public function test_payment_rule_rejects_an_amount_over_the_quota_balance(): void
    {
        $primera = $this->cuota(1, '500.00', '100.00');

        try {
            CuotaPagoRule::normalizar([
                ['cuota_id' => 1, 'monto' => '400.01'],
            ], [$primera], '400.01');

            $this->fail('Se esperaba CuotaMontoExcedidoException.');
        } catch (CuotaMontoExcedidoException $exception) {
            $this->assertStringContainsString('excede', $exception->getMessage());
        }
    }

    public function test_payment_rule_rejects_a_sum_that_does_not_match_the_payment(): void
    {
        $primera = $this->cuota(1, '500.00', '0.00');

        $this->expectException(CuotaPagoSumaInvalidaException::class);

        CuotaPagoRule::normalizar([
            ['cuota_id' => 1, 'monto' => '400.00'],
        ], [$primera], '500.00');
    }

    public function test_payment_rule_rejects_invalid_amounts(): void
    {
        $primera = $this->cuota(1, '500.00', '0.00');

        foreach (['0', '-1.00', '10.999', 'abc', ''] as $monto) {
            try {
                CuotaPagoRule::normalizar([
                    ['cuota_id' => 1, 'monto' => $monto],
                ], [$primera], '100.00');

                $this->fail('Se esperaba PlanCuotasMontoInvalidoException para '.var_export($monto, true));
            } catch (PlanCuotasMontoInvalidoException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    private function cuota(int $id, string $monto, string $pagado, EstadoCuota $estado = EstadoCuota::PENDIENTE): Cuota
    {
        $cuota = new Cuota([
            'plan_cuotas_id' => 1,
            'numero' => $id,
            'monto' => $monto,
            'monto_pagado' => $pagado,
            'fecha_vencimiento' => '2026-12-01',
            'estado' => $estado->value,
        ]);
        $cuota->id = $id;

        return $cuota;
    }
}
