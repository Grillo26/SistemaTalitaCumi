<?php

namespace App\Modules\Reportes\Providers;

use App\Modules\Reportes\Contracts\Alertas\AlertaReporteRendererContract;
use App\Modules\Reportes\Contracts\Alertas\UnavailableAlertaReporteRenderer;
use App\Modules\Reportes\Contracts\Ingresos\IngresoReporteRendererContract;
use App\Modules\Reportes\Contracts\Ingresos\UnavailableIngresoReporteRenderer;
use App\Modules\Reportes\Support\Alertas\DompdfAlertaReporteRenderer;
use App\Modules\Reportes\Support\Ingresos\DompdfIngresoReporteRenderer;
use App\Modules\Reportes\Support\ReportesModule;
use Dompdf\Dompdf;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

/**
 * Módulo 09 — Reportes y alertas.
 *
 * 9.1 Ingresos diarios y semanales y 9.2 Alertas de próximo pago. Los
 * submódulos posteriores agregan sus propios archivos de rutas y bindings.
 */
final class ReportesServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(
            IngresoReporteRendererContract::class,
            class_exists(Dompdf::class)
                ? DompdfIngresoReporteRenderer::class
                : UnavailableIngresoReporteRenderer::class,
        );

        $this->app->bind(
            AlertaReporteRendererContract::class,
            class_exists(Dompdf::class)
                ? DompdfAlertaReporteRenderer::class
                : UnavailableAlertaReporteRenderer::class,
        );
    }

    public function boot(): void
    {
        Route::middleware(['api', 'auth:sanctum'])
            ->prefix('api'.ReportesModule::MODULE_URL)
            ->name('api.reportes.')
            ->group(__DIR__.'/../routes-ingresos.php');

        Route::middleware(['api', 'auth:sanctum'])
            ->prefix('api'.ReportesModule::MODULE_URL)
            ->name('api.reportes.')
            ->group(__DIR__.'/../routes-alertas.php');
    }
}
