<?php

namespace Tests\Unit\Modules\Pagos\Anulaciones;

use App\Modules\Pagos\Contracts\Caja\ImputacionCajaAnulacion;
use App\Modules\Pagos\Enums\EstadoCajaDia;
use App\Modules\Pagos\Rules\Anulaciones\EfectoAnulacionRule;
use App\Modules\Pagos\Rules\Anulaciones\ImputacionCajaAnulacionRule;
use PHPUnit\Framework\TestCase;

/**
 * [08.04/RF-004, RF-016, RN-004] Reglas puras del efecto.
 */
final class EfectoAnulacionRuleTest extends TestCase
{
    public function test_canonical_balance_500_with_payments_300_and_200(): void
    {
        $efecto = EfectoAnulacionRule::calcular(
            montoEsperado: '500.00',
            pagadoVigente: '500.00',
            montoPago: '200.00',
            medioPago: 'efectivo',
            fechaPago: '2026-11-25',
            imputacion: $this->imputacion(),
        );

        $this->assertSame('0.00', $efecto->saldoAntes);
        $this->assertSame('200.00', $efecto->saldoDespues);
        $this->assertNull($efecto->bloqueo);
        $this->assertTrue($efecto->permite());
        $this->assertNotNull($efecto->hash);
        $this->assertSame(64, strlen($efecto->hash));
    }

    public function test_hash_changes_when_the_balance_changes(): void
    {
        $base = [
            'montoEsperado' => '500.00',
            'pagadoVigente' => '500.00',
            'montoPago' => '200.00',
            'medioPago' => 'efectivo',
            'fechaPago' => '2026-11-25',
        ];

        $primero = EfectoAnulacionRule::calcular(...$base, imputacion: $this->imputacion());
        $segundo = EfectoAnulacionRule::calcular(
            ...array_merge($base, ['pagadoVigente' => '300.00']),
            imputacion: $this->imputacion(),
        );

        $this->assertNotSame($primero->hash, $segundo->hash);
        $this->assertSame('0.00', $primero->saldoAntes);
        $this->assertSame('200.00', $segundo->saldoAntes);
    }

    public function test_negative_derived_balance_is_blocked(): void
    {
        $efecto = EfectoAnulacionRule::calcular(
            montoEsperado: '500.00',
            pagadoVigente: '600.00',
            montoPago: '200.00',
            medioPago: 'efectivo',
            fechaPago: '2026-11-25',
            imputacion: $this->imputacion(),
        );

        $this->assertFalse($efecto->permite());
        $this->assertNull($efecto->hash);
        $this->assertSame('ANULACION_SALDO_INCONSISTENTE', $efecto->bloqueo?->codigo);
    }

    public function test_closed_cash_blocks_the_effect(): void
    {
        $imputacion = ImputacionCajaAnulacionRule::resolver(
            fechaPago: '2026-11-25',
            hoy: '2026-11-25',
            cajaPagoId: 10,
            cajaPagoEstado: EstadoCajaDia::CERRADA->value,
            cajaHoyId: 10,
            cajaHoyEstado: EstadoCajaDia::CERRADA->value,
        );

        $efecto = EfectoAnulacionRule::calcular(
            montoEsperado: '500.00',
            pagadoVigente: '500.00',
            montoPago: '200.00',
            medioPago: 'efectivo',
            fechaPago: '2026-11-25',
            imputacion: $imputacion,
        );

        $this->assertFalse($efecto->permite());
        $this->assertNull($efecto->hash);
        $this->assertSame('CASH_CLOSED', $efecto->bloqueo?->codigo);
        $this->assertSame('REABRIR_CAJA', $efecto->bloqueo?->accionSugerida);
    }

    private function imputacion(): ImputacionCajaAnulacion
    {
        return new ImputacionCajaAnulacion(
            fechaImputacion: '2026-11-25',
            esAjuste: false,
            cajaId: null,
            estadoCaja: EstadoCajaDia::SIN_CAJA,
        );
    }
}
