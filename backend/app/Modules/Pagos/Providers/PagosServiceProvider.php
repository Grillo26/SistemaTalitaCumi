<?php

namespace App\Modules\Pagos\Providers;

use App\Modules\Pagos\Contracts\Analitica\AnaliticaIngresosContract;
use App\Modules\Pagos\Contracts\Analitica\EloquentAnaliticaIngresos;
use App\Modules\Pagos\Contracts\Anulaciones\AnulacionesReporteContract;
use App\Modules\Pagos\Contracts\Anulaciones\AnulacionReportePdfRendererContract;
use App\Modules\Pagos\Contracts\Anulaciones\EloquentAnulacionesReporte;
use App\Modules\Pagos\Contracts\Anulaciones\StubVentaMaterialAnulacionContract;
use App\Modules\Pagos\Contracts\Anulaciones\UnavailableAnulacionReportePdfRenderer;
use App\Modules\Pagos\Contracts\Anulaciones\VentaMaterialAnulacionContract;
use App\Modules\Pagos\Contracts\Caja\ActaCajaRendererContract;
use App\Modules\Pagos\Contracts\Caja\CajaOperativaContract;
use App\Modules\Pagos\Contracts\Caja\EloquentCajaOperativa;
use App\Modules\Pagos\Contracts\Caja\UnavailableActaCajaRenderer;
use App\Modules\Pagos\Contracts\ComprobantePagoContract;
use App\Modules\Pagos\Contracts\Comprobantes\ComprobanteDisponible;
use App\Modules\Pagos\Contracts\Comprobantes\ComprobanteRendererContract;
use App\Modules\Pagos\Contracts\Comprobantes\UnavailableComprobanteRenderer;
use App\Modules\Pagos\Contracts\EloquentPagosDelDia;
use App\Modules\Pagos\Contracts\Ingresos\EloquentIngresosReporte;
use App\Modules\Pagos\Contracts\Ingresos\IngresosReporteContract;
use App\Modules\Pagos\Contracts\PagosDelDiaContract;
use App\Modules\Pagos\Contracts\PayableEntityContract;
use App\Modules\Pagos\Contracts\PlanCuotas\CuotasAlertaContract;
use App\Modules\Pagos\Contracts\PlanCuotas\EloquentCuotasAlerta;
use App\Modules\Pagos\Contracts\StubPayableEntityContract;
use App\Modules\Pagos\Events\Caja\CajaAbierta;
use App\Modules\Pagos\Events\Caja\CajaActaReimpresa;
use App\Modules\Pagos\Events\Caja\CajaCerrada;
use App\Modules\Pagos\Events\Caja\CajaGastoAnulado;
use App\Modules\Pagos\Events\Caja\CajaGastoRegistrado;
use App\Modules\Pagos\Events\Caja\CajaReabierta;
use App\Modules\Pagos\Events\Comprobantes\ComprobanteAnulacionEmitido;
use App\Modules\Pagos\Events\Comprobantes\ComprobanteEmitido;
use App\Modules\Pagos\Events\Comprobantes\ComprobanteReimpreso;
use App\Modules\Pagos\Events\PagoAnulado;
use App\Modules\Pagos\Events\PagoRegistrado;
use App\Modules\Pagos\Events\PlanCuotas\CuotaAnulada;
use App\Modules\Pagos\Events\PlanCuotas\CuotaPagoImputado;
use App\Modules\Pagos\Events\PlanCuotas\CuotaPagoReversado;
use App\Modules\Pagos\Events\PlanCuotas\PlanCuotasActualizado;
use App\Modules\Pagos\Events\PlanCuotas\PlanCuotasAnulado;
use App\Modules\Pagos\Events\PlanCuotas\PlanCuotasCreado;
use App\Modules\Pagos\Listeners\Caja\RecordCajaAudit;
use App\Modules\Pagos\Listeners\Comprobantes\EmitirComprobantesDesdePago;
use App\Modules\Pagos\Listeners\Comprobantes\RecordComprobanteAudit;
use App\Modules\Pagos\Listeners\PlanCuotas\RecordPlanCuotasAudit;
use App\Modules\Pagos\Listeners\RecordPagoAnulacionAudit;
use App\Modules\Pagos\Listeners\RecordPagoAudit;
use App\Modules\Pagos\Support\Caja\DompdfActaCajaRenderer;
use App\Modules\Pagos\Support\Comprobantes\DompdfComprobanteRenderer;
use App\Modules\Pagos\Support\PagosModule;
use Dompdf\Dompdf;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

/**
 * Módulo 08 — Pagos y caja (08.01 pagos, 08.02 comprobantes, 08.03 caja diaria,
 * 08.04 anulación de pagos).
 *
 * Sin entidades pagables conectadas, el stub responde 503 y el registro no crea pagos.
 */
final class PagosServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(PayableEntityContract::class, StubPayableEntityContract::class);
        $this->app->bind(VentaMaterialAnulacionContract::class, StubVentaMaterialAnulacionContract::class);
        $this->app->bind(AnulacionesReporteContract::class, EloquentAnulacionesReporte::class);
        $this->app->bind(IngresosReporteContract::class, EloquentIngresosReporte::class);
        $this->app->bind(AnaliticaIngresosContract::class, EloquentAnaliticaIngresos::class);
        $this->app->bind(AnulacionReportePdfRendererContract::class, UnavailableAnulacionReportePdfRenderer::class);
        $this->app->bind(CuotasAlertaContract::class, EloquentCuotasAlerta::class);

        $this->app->bind(
            ComprobanteRendererContract::class,
            class_exists(Dompdf::class)
                ? DompdfComprobanteRenderer::class
                : UnavailableComprobanteRenderer::class,
        );
        $this->app->bind(ComprobantePagoContract::class, ComprobanteDisponible::class);
        $this->app->bind(PagosDelDiaContract::class, EloquentPagosDelDia::class);
        $this->app->bind(CajaOperativaContract::class, EloquentCajaOperativa::class);
        $this->app->bind(
            ActaCajaRendererContract::class,
            class_exists(Dompdf::class)
                ? DompdfActaCajaRenderer::class
                : UnavailableActaCajaRenderer::class,
        );
    }

    public function boot(): void
    {
        Event::listen(PagoRegistrado::class, RecordPagoAudit::class);
        Event::listen(PagoRegistrado::class, EmitirComprobantesDesdePago::class);
        Event::listen(PagoAnulado::class, RecordPagoAnulacionAudit::class);

        foreach ([
            PlanCuotasCreado::class,
            PlanCuotasActualizado::class,
            PlanCuotasAnulado::class,
            CuotaAnulada::class,
            CuotaPagoImputado::class,
            CuotaPagoReversado::class,
        ] as $event) {
            Event::listen($event, RecordPlanCuotasAudit::class);
        }

        foreach ([
            ComprobanteEmitido::class,
            ComprobanteReimpreso::class,
            ComprobanteAnulacionEmitido::class,
        ] as $event) {
            Event::listen($event, RecordComprobanteAudit::class);
        }

        foreach ([
            CajaAbierta::class,
            CajaGastoRegistrado::class,
            CajaGastoAnulado::class,
            CajaCerrada::class,
            CajaReabierta::class,
            CajaActaReimpresa::class,
        ] as $event) {
            Event::listen($event, RecordCajaAudit::class);
        }

        Route::middleware(['api', 'auth:sanctum'])
            ->prefix('api'.PagosModule::MODULE_URL)
            ->name('api.pagos.')
            ->group(__DIR__.'/../routes-plan-cuotas.php');

        Route::middleware(['api', 'auth:sanctum'])
            ->prefix('api'.PagosModule::MODULE_URL)
            ->name('api.pagos.')
            ->group(__DIR__.'/../routes-anulaciones.php');

        Route::middleware(['api', 'auth:sanctum'])
            ->prefix('api'.PagosModule::MODULE_URL)
            ->name('api.pagos.')
            ->group(__DIR__.'/../routes.php');

        Route::middleware(['api', 'auth:sanctum'])
            ->prefix('api'.PagosModule::MODULE_URL.'/comprobantes')
            ->name('api.pagos.comprobantes.')
            ->group(__DIR__.'/../routes-comprobantes.php');

        Route::middleware(['api', 'auth:sanctum'])
            ->prefix('api'.PagosModule::MODULE_URL.'/caja')
            ->name('api.pagos.caja.')
            ->group(__DIR__.'/../routes-caja.php');
    }
}
