<?php

namespace App\Modules\Inventario\Providers;

use App\Modules\Inventario\Contracts\InventarioReporteRendererContract;
use App\Modules\Inventario\Contracts\UnavailableInventarioReporteRenderer;
use App\Modules\Inventario\Events\ArticuloActualizado;
use App\Modules\Inventario\Events\ArticuloCreado;
use App\Modules\Inventario\Events\ArticuloDadoDeBaja;
use App\Modules\Inventario\Events\CategoriaActualizada;
use App\Modules\Inventario\Events\CategoriaCreada;
use App\Modules\Inventario\Events\CategoriaEstadoCambiado;
use App\Modules\Inventario\Events\ConteoRegistrado;
use App\Modules\Inventario\Listeners\RecordInventarioAudit;
use App\Modules\Inventario\Support\DompdfInventarioReporteRenderer;
use App\Modules\Inventario\Support\InventarioModule;
use Dompdf\Dompdf;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

/**
 * Módulo 10 — Inventario y ventas.
 *
 * 10.1 Inventario general: artículos por sucursal, categorías configurable
 * y historial de conteos.
 */
final class InventarioServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(
            InventarioReporteRendererContract::class,
            class_exists(Dompdf::class)
                ? DompdfInventarioReporteRenderer::class
                : UnavailableInventarioReporteRenderer::class,
        );
    }

    public function boot(): void
    {
        foreach ([
            ArticuloCreado::class,
            ArticuloActualizado::class,
            ConteoRegistrado::class,
            ArticuloDadoDeBaja::class,
            CategoriaCreada::class,
            CategoriaActualizada::class,
            CategoriaEstadoCambiado::class,
        ] as $event) {
            Event::listen($event, RecordInventarioAudit::class);
        }

        Route::middleware('api')
            ->prefix('api'.InventarioModule::MODULE_URL_GENERAL)
            ->name('api.inventario.general.')
            ->group(__DIR__.'/../routes-general.php');
    }
}
