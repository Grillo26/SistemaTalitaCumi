<?php

namespace Tests\Feature\Modules\Pagos;

use App\Modules\Pagos\Actions\Comprobantes\EmitirComprobanteAnulacionAction;
use App\Modules\Pagos\Contracts\Comprobantes\ComprobanteViewModelFactory;
use App\Modules\Pagos\Enums\ComprobanteMarca;
use App\Modules\Pagos\Enums\PapelComprobante;
use App\Modules\Pagos\Exceptions\Comprobantes\ComprobanteAnulacionDuplicadaException;
use App\Modules\Pagos\Exceptions\Comprobantes\ComprobanteAnulacionInvalidaException;
use App\Modules\Pagos\Models\Comprobante;
use App\Modules\Pagos\Models\Pago;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

final class ComprobanteAnulacionTest extends PagosTestCase
{
    public function test_annulment_receipt_is_linked_to_original_and_audited_as_critical(): void
    {
        [$pago, $original, $escenario] = $this->pagoAnulado();

        $anulacion = app(EmitirComprobanteAnulacionAction::class)(
            $pago,
            'Error de monto',
            CarbonImmutable::now('America/La_Paz'),
            $escenario['user'],
            '127.0.0.1',
        );

        $this->assertSame('anulacion', $anulacion->tipo->value);
        $this->assertSame($original->id, $anulacion->comprobante_origen_id);
        $this->assertSame($pago->id, $anulacion->pago_id);
        $this->assertStringContainsString('-AN-TC-', $anulacion->numero_visible);
        $this->assertSame('Error de monto', $anulacion->contenido['anulacion']['motivo']);
        $this->assertSame($original->numero_visible, $anulacion->contenido['original']['numero_visible']);

        $viewModel = app(ComprobanteViewModelFactory::class)->make(
            $anulacion,
            ComprobanteMarca::ORIGINAL,
            PapelComprobante::A5,
            true,
            null,
            'America/La_Paz',
        );
        $this->assertFalse($viewModel->anulado, 'El comprobante de anulación no debe llevar la marca ANULADO.');
        $this->assertSame('COMPROBANTE DE ANULACIÓN', $viewModel->titulo());

        $bitacora = DB::table('bitacora')
            ->where('entidad', 'comprobante')
            ->where('accion', 'EMITIR_ANULACION')
            ->firstOrFail();

        $this->assertTrue((bool) $bitacora->critico);
        $this->assertSame($anulacion->id, (int) $bitacora->entidad_id);
    }

    public function test_annulment_requires_an_annulled_payment(): void
    {
        $escenario = $this->escenarioPaquete('recepcion');
        $this->usarEntidadesFake();
        $paquete = $this->paqueteFila($escenario);
        $pago = Pago::query()->findOrFail((int) $this->registrar($paquete, [$this->efectivo('100')])->json('data.lineas.0.id'));

        $this->expectException(ComprobanteAnulacionInvalidaException::class);

        app(EmitirComprobanteAnulacionAction::class)(
            $pago,
            'Motivo',
            CarbonImmutable::now('America/La_Paz'),
            $escenario['user'],
        );
    }

    public function test_annulment_cannot_be_emitted_twice_for_the_same_payment(): void
    {
        [$pago, , $escenario] = $this->pagoAnulado();
        $action = app(EmitirComprobanteAnulacionAction::class);

        $action($pago, 'Motivo', CarbonImmutable::now('America/La_Paz'), $escenario['user']);

        $this->expectException(ComprobanteAnulacionDuplicadaException::class);

        $action($pago, 'Motivo', CarbonImmutable::now('America/La_Paz'), $escenario['user']);
    }

    /**
     * @return array{0: Pago, 1: Comprobante, 2: array<string, mixed>}
     */
    private function pagoAnulado(): array
    {
        $escenario = $this->escenarioPaquete('recepcion');
        $this->usarEntidadesFake();
        $paquete = $this->paqueteFila($escenario);
        $pagoId = (int) $this->registrar($paquete, [$this->efectivo('100')])->json('data.lineas.0.id');
        $original = $this->comprobanteDePago($pagoId);

        DB::table('pago')->where('id', $pagoId)->update([
            'estado' => 'anulado',
            'anulado_en' => now(),
            'anulado_por' => $escenario['user']->id,
            'motivo_anulacion' => 'Error de monto',
        ]);

        return [Pago::query()->findOrFail($pagoId), $original, $escenario];
    }
}
