<?php

namespace Tests\Unit\Modules\Pagos;

use App\Modules\Pagos\Contracts\Comprobantes\ComprobanteContenido;
use App\Modules\Pagos\Contracts\Comprobantes\ComprobanteViewModel;
use App\Modules\Pagos\Enums\ComprobanteMarca;
use App\Modules\Pagos\Enums\PapelComprobante;
use App\Modules\Pagos\Enums\TipoComprobante;
use App\Modules\Pagos\Models\Comprobante;
use App\Modules\Pagos\Rules\Comprobantes\NormalizarNumeroComprobanteRule;
use App\Modules\Pagos\Support\Comprobantes\ComprobanteDateFormatter;
use App\Modules\Pagos\Support\Comprobantes\ComprobanteFilename;
use App\Modules\Pagos\Support\Comprobantes\ComprobanteMoneyFormatter;
use Carbon\CarbonImmutable;
use PHPUnit\Framework\TestCase;

final class ComprobanteRulesTest extends TestCase
{
    public function test_number_normalization_accepts_prefix_spaces_and_lowercase(): void
    {
        $this->assertSame('TC-000001', NormalizarNumeroComprobanteRule::normalizar(' tc-000001 '));
        $this->assertSame('CEN-TC-000001', NormalizarNumeroComprobanteRule::normalizar('CEN TC-000001'));
        $this->assertTrue(NormalizarNumeroComprobanteRule::soloDigitos('000001'));
        $this->assertFalse(NormalizarNumeroComprobanteRule::soloDigitos('TC-000001'));
        $this->assertSame(6, NormalizarNumeroComprobanteRule::anchoNumero('{prefijo}-{numero:6}'));
    }

    public function test_money_and_date_formatting_are_exact_and_localized(): void
    {
        $this->assertSame('Bs. 1.234,50', ComprobanteMoneyFormatter::formatear('1234.5'));
        $this->assertSame('25/11/2026', ComprobanteDateFormatter::fecha('2026-11-25', 'America/La_Paz'));
        $this->assertSame('25/11/2026 10:30', ComprobanteDateFormatter::fechaHora(CarbonImmutable::parse('2026-11-25 14:30:00', 'UTC'), 'America/La_Paz'));
    }

    public function test_filename_has_no_personal_data(): void
    {
        $comprobante = new Comprobante([
            'numero_visible' => 'CEN-TC-000001',
            'tipo' => 'pago',
        ]);
        $comprobante->id = 7;

        $this->assertSame('comprobante-CEN-TC-000001.pdf', ComprobanteFilename::para($comprobante));
    }

    public function test_view_model_marks_reprint_and_annulled(): void
    {
        $contenido = ComprobanteContenido::fromArray([
            'centro' => ['nombre' => 'Centro'],
            'sucursal' => ['codigo' => 'CEN', 'nombre' => 'Sucursal'],
            'numero' => ['correlativo' => 'TC-000001', 'visible' => 'CEN-TC-000001'],
            'fecha_pago' => '25/11/2026',
            'fecha_emision' => '25/11/2026 10:00',
            'paciente' => ['nombre' => 'Ana'],
            'tutor' => ['nombre' => 'Tutor'],
            'concepto' => 'Paquete',
            'monto' => ['valor' => '100.00', 'texto' => 'Bs. 100,00'],
            'medio' => ['codigo' => 'efectivo', 'nombre' => 'Efectivo'],
            'usuario_registro' => ['nombre' => 'Recepción'],
            'leyenda_no_factura' => 'Este documento NO es factura',
            'moneda' => ['codigo' => 'BOB', 'simbolo' => 'Bs'],
        ]);

        $vm = new ComprobanteViewModel(
            tipo: TipoComprobante::PAGO,
            contenido: $contenido,
            marca: ComprobanteMarca::REIMPRESION,
            anulado: true,
            fechaReimpresion: '26/11/2026 09:00',
            papel: PapelComprobante::A5,
            logoPath: null,
        );

        $this->assertSame('COMPROBANTE DE PAGO', $vm->titulo());
        $this->assertTrue($vm->esReimpresion());
        $this->assertTrue($vm->anulado);
        $this->assertSame('Bs. 100,00', $vm->contenido->montoTexto);
        $this->assertNull($vm->contenido->saldoValor);
    }
}
