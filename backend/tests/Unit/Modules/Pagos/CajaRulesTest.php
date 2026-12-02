<?php

namespace Tests\Unit\Modules\Pagos;

use App\Modules\Pagos\Enums\EstadoCaja;
use App\Modules\Pagos\Enums\EstadoCajaDia;
use App\Modules\Pagos\Exceptions\Caja\CajaCerradaException;
use App\Modules\Pagos\Exceptions\Caja\CajaDiferenciaConfirmacionException;
use App\Modules\Pagos\Exceptions\Caja\CajaMontoInvalidoException;
use App\Modules\Pagos\Exceptions\Caja\CajaNoAbiertaException;
use App\Modules\Pagos\Exceptions\Caja\CajaObservacionesRequeridasException;
use App\Modules\Pagos\Models\Caja;
use App\Modules\Pagos\Rules\Caja\CajaEstadoDiaRule;
use App\Modules\Pagos\Rules\Caja\DiferenciaCajaRule;
use App\Modules\Pagos\Rules\Caja\MontoCajaRule;
use App\Modules\Pagos\Rules\Caja\MontoGastoRule;
use PHPUnit\Framework\TestCase;

final class CajaRulesTest extends TestCase
{
    public function test_initial_amount_accepts_zero_and_normalizes(): void
    {
        $this->assertSame('0.00', MontoCajaRule::normalizar('0', true));
        $this->assertSame('200.00', MontoCajaRule::normalizar('200', true));
        $this->assertSame('10.50', MontoCajaRule::normalizar('10.5', true));
        $this->assertSame('9999999999.99', MontoCajaRule::normalizar('9999999999.99', true));
    }

    public function test_amount_rejects_floats_negative_rounding_and_zero_for_gastos(): void
    {
        foreach ([-1, '10.999', '1e3', '', 'abc', 10.5] as $invalido) {
            try {
                MontoCajaRule::normalizar($invalido, true);
                $this->fail('Se esperaba CajaMontoInvalidoException para '.var_export($invalido, true));
            } catch (CajaMontoInvalidoException) {
                $this->addToAssertionCount(1);
            }
        }

        $this->expectException(CajaMontoInvalidoException::class);
        MontoGastoRule::normalizar('0');
    }

    public function test_difference_is_contado_minus_esperado(): void
    {
        $this->assertSame('-20.00', DiferenciaCajaRule::calcular('500.00', '480.00'));
        $this->assertSame('0.00', DiferenciaCajaRule::calcular('500.00', '500.00'));
        $this->assertSame('15.50', DiferenciaCajaRule::calcular('484.50', '500.00'));
    }

    public function test_observations_are_required_only_for_non_zero_difference(): void
    {
        DiferenciaCajaRule::assertObservaciones('0.00', null);
        $this->addToAssertionCount(1);

        $this->expectException(CajaObservacionesRequeridasException::class);
        DiferenciaCajaRule::assertObservaciones('-20.00', '   ');
    }

    public function test_threshold_uses_absolute_value_and_strict_greater_than(): void
    {
        $this->assertFalse(DiferenciaCajaRule::superaUmbral('50.00', '50.00'));
        $this->assertFalse(DiferenciaCajaRule::superaUmbral('-50.00', '50.00'));
        $this->assertTrue(DiferenciaCajaRule::superaUmbral('50.01', '50.00'));
        $this->assertTrue(DiferenciaCajaRule::superaUmbral('-70.00', '50.00'));
    }

    public function test_confirmation_is_required_above_threshold(): void
    {
        DiferenciaCajaRule::assertConfirmacion('50.00', '50.00', false);
        $this->addToAssertionCount(1);

        $this->expectException(CajaDiferenciaConfirmacionException::class);
        DiferenciaCajaRule::assertConfirmacion('-70.00', '50.00', false);
    }

    public function test_day_states_follow_rn002(): void
    {
        $this->assertSame(EstadoCajaDia::SIN_CAJA, CajaEstadoDiaRule::para(null));

        $abierta = new Caja(['estado' => EstadoCaja::ABIERTA]);
        $cerrada = new Caja(['estado' => EstadoCaja::CERRADA]);

        $this->assertSame(EstadoCajaDia::ABIERTA, CajaEstadoDiaRule::para($abierta));
        $this->assertSame(EstadoCajaDia::CERRADA, CajaEstadoDiaRule::para($cerrada));

        $this->assertTrue(CajaEstadoDiaRule::assertPermitePago(null)->pendienteCaja());

        $this->expectException(CajaCerradaException::class);
        CajaEstadoDiaRule::assertPermitePago($cerrada);
    }

    public function test_gastos_require_open_cash(): void
    {
        $this->expectException(CajaNoAbiertaException::class);
        CajaEstadoDiaRule::assertPermiteGasto(null);
    }
}
