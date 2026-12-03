<?php

namespace App\Modules\Reportes\Providers;

use App\Modules\Reportes\Contracts\Ingresos\IngresoReporteRendererContract;
use App\Modules\Reportes\Contracts\Ingresos\UnavailableIngresoReporteRenderer;
use App\Modules\Reportes\Support\Ingresos\DompdfIngresoReporteRenderer;
use App\Modules\Reportes\Support\ReportesModule;
use Dompdf\Dompdf;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

/**
 * Módulo 09 — Reportes y alertas.
 *
 * 9.1 Ingresos diarios y semanales. Los submódulos posteriores agregan sus
 * propios archivos de rutas y bindings.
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
    }

    public function boot(): void
    {
        Route::middleware(['api', 'auth:sanctum'])
            ->prefix('api'.ReportesModule::MODULE_URL)
            ->name('api.reportes.')
            ->group(__DIR__.'/../routes-ingresos.php');
    }
}
