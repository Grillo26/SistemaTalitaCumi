<?php

namespace Tests\Feature\Modules\Pagos;

use App\Modules\Pagos\Contracts\Comprobantes\ComprobanteContenido;
use App\Modules\Pagos\Models\Comprobante;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

final class ComprobanteEmisionTest extends PagosTestCase
{
    public function test_payment_registration_emits_one_comprobante_with_snapshot_and_audit(): void
    {
        $escenario = $this->escenarioPaquete('recepcion');
        $this->usarEntidadesFake();
        $paquete = $this->paqueteFila($escenario);

        $respuesta = $this->registrar($paquete, [$this->efectivo('500.00')])->assertCreated();
        $pagoId = (int) $respuesta->json('data.lineas.0.id');

        $comprobante = $this->comprobanteDePago($pagoId);

        $this->assertSame('pago', $comprobante->tipo->value);
        $this->assertSame('TC-000001', $comprobante->numero_correlativo);
        $this->assertSame($escenario['branch']->codigo.'-TC-000001', $comprobante->numero_visible);
        $this->assertSame('500.00', $comprobante->contenido['monto']['valor']);
        $this->assertSame('Bs. 500,00', $comprobante->contenido['monto']['texto']);
        $this->assertSame('Este documento NO es factura', $comprobante->contenido['leyenda_no_factura']);
        $this->assertSame(
            trim($escenario['paciente']->nombre.' '.$escenario['paciente']->apellido_paterno),
            $comprobante->contenido['paciente']['nombre'],
        );
        $this->assertSame($escenario['tutor']->nombre_completo, $comprobante->contenido['tutor']['nombre']);
        $this->assertNull($comprobante->contenido['saldo']);
        $this->assertSame('Paquete de sesiones #'.$paquete, $comprobante->contenido['concepto']);

        $bitacora = $this->bitacoraComprobantes();
        $this->assertCount(1, $bitacora);
        $this->assertSame('EMITIR', $bitacora->first()->accion);
        $this->assertFalse((bool) $bitacora->first()->critico);
        $this->assertSame($comprobante->id, (int) $bitacora->first()->entidad_id);
        $this->assertArrayNotHasKey('paciente_nombre', (array) $bitacora->first()->datos_nuevos);
    }

    public function test_partial_payment_snapshot_includes_pending_balance(): void
    {
        $escenario = $this->escenarioPaquete('recepcion');
        $this->usarEntidadesFake();
        $paquete = $this->paqueteFila($escenario);
        $pagoId = (int) $this->registrar($paquete, [$this->efectivo('200.00')])->json('data.lineas.0.id');
        $comprobante = $this->comprobanteDePago($pagoId);

        $this->assertSame('300.00', $comprobante->contenido['saldo']['valor']);
        $this->assertSame('Bs. 300,00', $comprobante->contenido['saldo']['texto']);
    }

    public function test_combined_payment_emits_one_comprobante_per_payment(): void
    {
        $escenario = $this->escenarioPaquete('recepcion');
        $this->usarEntidadesFake();
        $paquete = $this->paqueteFila($escenario);

        $respuesta = $this->registrar($paquete, [$this->efectivo('100'), $this->qr('50', 'REF-EMISION')])->assertCreated();

        $ids = collect($respuesta->json('data.lineas'))->pluck('id')->map(fn ($id) => (int) $id);
        $this->assertSame(2, Comprobante::query()->whereIn('pago_id', $ids)->count());
        $this->assertSame(2, $this->bitacoraComprobantes()->count());
    }

    public function test_idempotent_replay_does_not_duplicate_comprobante(): void
    {
        $escenario = $this->escenarioPaquete('recepcion');
        $this->usarEntidadesFake();
        $paquete = $this->paqueteFila($escenario);
        $payload = $this->payloadPago($paquete, [$this->efectivo('100')], ['clave_idempotencia' => 'idem-comprobante-01']);

        $this->postJson('/api/pagos', $payload)->assertCreated();
        $this->postJson('/api/pagos', $payload)->assertOk()->assertJsonPath('data.replay', true);

        $this->assertSame(1, Comprobante::query()->count());
        $this->assertCount(1, $this->bitacoraComprobantes());
    }

    public function test_snapshot_does_not_change_when_live_data_changes(): void
    {
        $escenario = $this->escenarioPaquete('recepcion');
        $this->usarEntidadesFake();
        $paquete = $this->paqueteFila($escenario);
        $pagoId = (int) $this->registrar($paquete, [$this->efectivo('100')])->json('data.lineas.0.id');
        $comprobante = $this->comprobanteDePago($pagoId);
        $original = ComprobanteContenido::fromArray($comprobante->contenido);

        DB::table('sucursal')->where('id', $escenario['branch']->id)->update([
            'nombre' => 'Sucursal Cambiada',
            'direccion' => 'Dirección nueva',
        ]);
        DB::table('paciente')->where('id', $escenario['paciente']->id)->update(['nombre' => 'Paciente Cambiado']);
        DB::table('configuracion')->where('clave', 'nombre_centro')->update(['valor' => 'Centro Cambiado']);

        $comprobante->refresh();
        $actual = ComprobanteContenido::fromArray((array) $comprobante->contenido);

        $this->assertSame($original->sucursal['nombre'], $actual->sucursal['nombre']);
        $this->assertSame($original->pacienteNombre, $actual->pacienteNombre);
        $this->assertSame($original->centro['nombre'], $actual->centro['nombre']);
    }

    public function test_logo_is_frozen_in_private_storage(): void
    {
        Storage::fake('public');
        Storage::fake('local');
        Storage::disk('public')->put('logo.png', 'fake-png-bytes');

        DB::table('configuracion')->where('clave', 'centro.logo')->update(['valor' => 'logo.png']);
        Cache::flush();

        $escenario = $this->escenarioPaquete('recepcion');
        $this->usarEntidadesFake();
        $paquete = $this->paqueteFila($escenario);
        $pagoId = (int) $this->registrar($paquete, [$this->efectivo('100')])->json('data.lineas.0.id');
        $comprobante = $this->comprobanteDePago($pagoId);

        $this->assertNotNull($comprobante->contenido['logo']);
        $path = (string) $comprobante->contenido['logo']['path'];
        Storage::disk('local')->assertExists($path);

        Storage::disk('public')->put('logo.png', 'otro-logo');

        $this->assertSame(
            $comprobante->contenido['logo']['hash'],
            hash('sha256', Storage::disk('local')->get($path)),
        );
    }
}
