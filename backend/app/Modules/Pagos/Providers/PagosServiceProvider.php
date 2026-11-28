<?php

namespace App\Modules\Pagos\Providers;

use App\Modules\Pagos\Contracts\ComprobantePagoContract;
use App\Modules\Pagos\Contracts\Comprobantes\ComprobanteDisponible;
use App\Modules\Pagos\Contracts\Comprobantes\ComprobanteRendererContract;
use App\Modules\Pagos\Contracts\Comprobantes\UnavailableComprobanteRenderer;
use App\Modules\Pagos\Contracts\EloquentPagosDelDia;
use App\Modules\Pagos\Contracts\PagosDelDiaContract;
use App\Modules\Pagos\Contracts\PayableEntityContract;
use App\Modules\Pagos\Contracts\StubPayableEntityContract;
use App\Modules\Pagos\Events\Comprobantes\ComprobanteAnulacionEmitido;
use App\Modules\Pagos\Events\Comprobantes\ComprobanteEmitido;
use App\Modules\Pagos\Events\Comprobantes\ComprobanteReimpreso;
use App\Modules\Pagos\Events\PagoRegistrado;
use App\Modules\Pagos\Listeners\Comprobantes\EmitirComprobantesDesdePago;
use App\Modules\Pagos\Listeners\Comprobantes\RecordComprobanteAudit;
use App\Modules\Pagos\Listeners\RecordPagoAudit;
use App\Modules\Pagos\Support\Comprobantes\DompdfComprobanteRenderer;
use App\Modules\Pagos\Support\PagosModule;
use Dompdf\Dompdf;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

/**
 * Módulo 08 — Pagos y caja (submódulo 08.01: registro de pagos y saldos).
 *
 * Sin entidades pagables conectadas, el stub responde 503 y el registro no crea pagos.
 */
final class PagosServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(PayableEntityContract::class, StubPayableEntityContract::class);

        $this->app->bind(
            ComprobanteRendererContract::class,
            class_exists(Dompdf::class)
                ? DompdfComprobanteRenderer::class
                : UnavailableComprobanteRenderer::class,
        );
        $this->app->bind(ComprobantePagoContract::class, ComprobanteDisponible::class);
        $this->app->bind(PagosDelDiaContract::class, EloquentPagosDelDia::class);
    }

    public function boot(): void
    {
        Event::listen(PagoRegistrado::class, RecordPagoAudit::class);
        Event::listen(PagoRegistrado::class, EmitirComprobantesDesdePago::class);

        foreach ([
            ComprobanteEmitido::class,
            ComprobanteReimpreso::class,
            ComprobanteAnulacionEmitido::class,
        ] as $event) {
            Event::listen($event, RecordComprobanteAudit::class);
        }

        Route::middleware(['api', 'auth:sanctum'])
            ->prefix('api'.PagosModule::MODULE_URL)
            ->name('api.pagos.')
            ->group(__DIR__.'/../routes.php');

        Route::middleware(['api', 'auth:sanctum'])
            ->prefix('api'.PagosModule::MODULE_URL.'/comprobantes')
            ->name('api.pagos.comprobantes.')
            ->group(__DIR__.'/../routes-comprobantes.php');
    }
}
