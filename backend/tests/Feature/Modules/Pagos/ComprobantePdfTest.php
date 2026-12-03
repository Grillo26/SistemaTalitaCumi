<?php

namespace Tests\Feature\Modules\Pagos;

use App\Modules\Pagos\Contracts\Comprobantes\ComprobanteRendererContract;
use App\Modules\Pagos\Contracts\Comprobantes\UnavailableComprobanteRenderer;
use App\Modules\Pagos\Models\ComprobanteEntrega;
use Illuminate\Support\Facades\DB;

final class ComprobantePdfTest extends PagosTestCase
{
    public function test_original_pdf_is_delivered_once_and_reprint_is_marked_and_audited(): void
    {
        $escenario = $this->escenarioPaquete('recepcion');
        $this->usarEntidadesFake();
        $paquete = $this->paqueteFila($escenario);
        $pagoId = (int) $this->registrar($paquete, [$this->efectivo('100')])->json('data.lineas.0.id');
        $comprobante = $this->comprobanteDePago($pagoId);

        $original = $this->get("/api/pagos/comprobantes/{$comprobante->id}/pdf?papel=a5")
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');

        $this->assertStringContainsString('no-store', (string) $original->headers->get('Cache-Control'));
        $this->assertStringStartsWith('%PDF', $original->getContent());
        $this->assertStringContainsString('attachment; filename="comprobante-', (string) $original->headers->get('Content-Disposition'));

        $this->get("/api/pagos/comprobantes/{$comprobante->id}/pdf")
            ->assertStatus(409)
            ->assertJsonPath('code', 'COMPROBANTE_YA_ENTREGADO');

        $reimpresion = $this->postJson("/api/pagos/comprobantes/{$comprobante->id}/reimprimir?papel=a4", [])
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');

        $this->assertStringStartsWith('%PDF', $reimpresion->getContent());
        $this->assertSame(1, ComprobanteEntrega::query()
            ->where('comprobante_id', $comprobante->id)
            ->where('tipo', 'original')
            ->count());
        $this->assertSame(1, ComprobanteEntrega::query()
            ->where('comprobante_id', $comprobante->id)
            ->where('tipo', 'reimpresion')
            ->count());
        $this->assertSame(1, $this->bitacoraComprobantes()->where('accion', 'REIMPRIMIR')->count());

        $this->getJson("/api/pagos/comprobantes/{$comprobante->id}")
            ->assertOk()
            ->assertJsonPath('data.original_entregado', true)
            ->assertJsonPath('data.reimpresiones', 1);
    }

    public function test_reprint_is_fail_closed_when_audit_fails(): void
    {
        $escenario = $this->escenarioPaquete('recepcion');
        $this->usarEntidadesFake();
        $paquete = $this->paqueteFila($escenario);
        $pagoId = (int) $this->registrar($paquete, [$this->efectivo('100')])->json('data.lineas.0.id');
        $comprobante = $this->comprobanteDePago($pagoId);

        $this->get("/api/pagos/comprobantes/{$comprobante->id}/pdf")->assertOk();

        $this->crearTriggerFalloReimpresion();

        $this->postJson("/api/pagos/comprobantes/{$comprobante->id}/reimprimir", [])
            ->assertStatus(503)
            ->assertJsonPath('code', 'AUDIT_UNAVAILABLE');

        $this->assertSame(0, ComprobanteEntrega::query()
            ->where('comprobante_id', $comprobante->id)
            ->where('tipo', 'reimpresion')
            ->count());

        $this->quitarTriggerFalloReimpresion();
    }

    public function test_pdf_unavailable_does_not_consume_the_original_delivery(): void
    {
        $escenario = $this->escenarioPaquete('recepcion');
        $this->usarEntidadesFake();
        $paquete = $this->paqueteFila($escenario);
        $pagoId = (int) $this->registrar($paquete, [$this->efectivo('100')])->json('data.lineas.0.id');
        $comprobante = $this->comprobanteDePago($pagoId);

        $this->app->instance(ComprobanteRendererContract::class, new UnavailableComprobanteRenderer);

        $this->get("/api/pagos/comprobantes/{$comprobante->id}/pdf")
            ->assertStatus(503)
            ->assertJsonPath('code', 'PDF_UNAVAILABLE');

        $this->assertSame(0, ComprobanteEntrega::query()->where('comprobante_id', $comprobante->id)->count());
    }

    public function test_pdf_and_detail_are_hidden_for_another_branch(): void
    {
        $escenario = $this->escenarioPaquete('recepcion');
        $this->usarEntidadesFake();
        $paquete = $this->paqueteFila($escenario);
        $pagoId = (int) $this->registrar($paquete, [$this->efectivo('100')])->json('data.lineas.0.id');
        $comprobante = $this->comprobanteDePago($pagoId);

        $otra = $this->branch();
        $otro = $this->actingAsRole('recepcion');
        $this->withBranch($otro, $otra);

        $this->getJson("/api/pagos/comprobantes/{$comprobante->id}")
            ->assertNotFound()
            ->assertJsonPath('code', 'COMPROBANTE_NOT_FOUND');
        $this->get("/api/pagos/comprobantes/{$comprobante->id}/pdf")->assertNotFound();
    }

    public function test_por_pago_returns_all_receipts_after_registration(): void
    {
        $escenario = $this->escenarioPaquete('recepcion');
        $this->usarEntidadesFake();
        $paquete = $this->paqueteFila($escenario);
        $pagoId = (int) $this->registrar($paquete, [$this->efectivo('100')])->json('data.lineas.0.id');

        $this->getJson("/api/pagos/comprobantes/por-pago/{$pagoId}")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.numero_correlativo', 'TC-000001');
    }

    private function crearTriggerFalloReimpresion(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::unprepared(<<<'SQL'
                CREATE OR REPLACE FUNCTION fn_test_fallo_reimpresion() RETURNS trigger AS $$
                BEGIN
                    IF NEW.accion = 'REIMPRIMIR' THEN RAISE EXCEPTION 'auditoría no disponible (prueba)'; END IF;
                    RETURN NEW;
                END;
                $$ LANGUAGE plpgsql;
                CREATE TRIGGER tg_test_fallo_reimpresion BEFORE INSERT ON bitacora
                FOR EACH ROW EXECUTE FUNCTION fn_test_fallo_reimpresion();
            SQL);

            return;
        }

        DB::unprepared("CREATE TRIGGER tg_test_fallo_reimpresion BEFORE INSERT ON bitacora WHEN NEW.accion = 'REIMPRIMIR' BEGIN SELECT RAISE(ABORT, 'auditoria no disponible (prueba)'); END;");
    }

    private function quitarTriggerFalloReimpresion(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::unprepared('DROP TRIGGER IF EXISTS tg_test_fallo_reimpresion ON bitacora');
            DB::unprepared('DROP FUNCTION IF EXISTS fn_test_fallo_reimpresion()');

            return;
        }

        DB::unprepared('DROP TRIGGER IF EXISTS tg_test_fallo_reimpresion');
    }
}
