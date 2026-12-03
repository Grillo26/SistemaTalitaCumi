<?php

namespace Tests\Unit\Modules\Pagos\Anulaciones;

use App\Modules\Pagos\Rules\Anulaciones\ImputacionCajaAnulacionRule;
use PHPUnit\Framework\TestCase;

/**
 * [08.04/RF-005, RF-006, RN-005] Regla pura de imputación a caja.
 */
final class ImputacionCajaAnulacionRuleTest extends TestCase
{
    public function test_same_day_open_cash_is_imputed_to_the_payment_date(): void
    {
        $imputacion = ImputacionCajaAnulacionRule::resolver(
            '2026-11-25', '2026-11-25', 7, 'abierta', 7, 'abierta',
        );

        $this->assertTrue($imputacion->permite());
        $this->assertSame('2026-11-25', $imputacion->fechaImputacion);
        $this->assertFalse($imputacion->esAjuste);
        $this->assertSame(7, $imputacion->cajaId);
    }

    public function test_same_day_without_cash_is_allowed(): void
    {
        $imputacion = ImputacionCajaAnulacionRule::resolver(
            '2026-11-25', '2026-11-25', null, 'sin_caja', null, 'sin_caja',
        );

        $this->assertTrue($imputacion->permite());
        $this->assertSame('2026-11-25', $imputacion->fechaImputacion);
        $this->assertNull($imputacion->cajaId);
        $this->assertFalse($imputacion->esAjuste);
    }

    public function test_same_day_closed_cash_is_blocked(): void
    {
        $imputacion = ImputacionCajaAnulacionRule::resolver(
            '2026-11-25', '2026-11-25', 7, 'cerrada', 7, 'cerrada',
        );

        $this->assertFalse($imputacion->permite());
        $this->assertSame('CASH_CLOSED', $imputacion->motivoBloqueo);
        $this->assertSame('REABRIR_CAJA', $imputacion->accionSugerida);
    }

    public function test_previous_day_closed_cash_moves_to_today_as_adjustment(): void
    {
        $imputacion = ImputacionCajaAnulacionRule::resolver(
            '2026-11-24', '2026-11-25', 3, 'cerrada', 9, 'abierta',
        );

        $this->assertTrue($imputacion->permite());
        $this->assertSame('2026-11-25', $imputacion->fechaImputacion);
        $this->assertTrue($imputacion->esAjuste);
        $this->assertSame(9, $imputacion->cajaId);
    }

    public function test_previous_day_closed_and_today_without_cash_is_allowed(): void
    {
        $imputacion = ImputacionCajaAnulacionRule::resolver(
            '2026-11-24', '2026-11-25', 3, 'cerrada', null, 'sin_caja',
        );

        $this->assertTrue($imputacion->permite());
        $this->assertSame('2026-11-25', $imputacion->fechaImputacion);
        $this->assertTrue($imputacion->esAjuste);
        $this->assertNull($imputacion->cajaId);
    }

    public function test_previous_day_closed_and_today_closed_is_blocked(): void
    {
        $imputacion = ImputacionCajaAnulacionRule::resolver(
            '2026-11-24', '2026-11-25', 3, 'cerrada', 9, 'cerrada',
        );

        $this->assertFalse($imputacion->permite());
        $this->assertSame('CASH_CLOSED', $imputacion->motivoBloqueo);
        $this->assertTrue($imputacion->esAjuste);
        $this->assertSame('2026-11-25', $imputacion->fechaImputacion);
    }
}
