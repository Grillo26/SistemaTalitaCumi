<?php

namespace App\Modules\Inventario\Providers;

use App\Modules\Inventario\Contracts\EloquentMaterialDirectory;
use App\Modules\Inventario\Contracts\EloquentMaterialStock;
use App\Modules\Inventario\Contracts\MaterialDirectoryContract;
use App\Modules\Inventario\Contracts\MaterialReporteRendererContract;
use App\Modules\Inventario\Contracts\MaterialStockContract;
use App\Modules\Inventario\Contracts\MaterialVentasUsageContract;
use App\Modules\Inventario\Contracts\StubMaterialVentasUsage;
use App\Modules\Inventario\Contracts\UnavailableMaterialReporteRenderer;
use App\Modules\Inventario\Events\MaterialActualizado;
use App\Modules\Inventario\Events\MaterialCategoriaActualizada;
use App\Modules\Inventario\Events\MaterialCategoriaCreada;
use App\Modules\Inventario\Events\MaterialCategoriaEstadoCambiado;
use App\Modules\Inventario\Events\MaterialCreado;
use App\Modules\Inventario\Events\MaterialEstadoCambiado;
use App\Modules\Inventario\Events\MaterialPrecioActualizado;
use App\Modules\Inventario\Events\MaterialStockAjustado;
use App\Modules\Inventario\Listeners\RecordMaterialAudit;
use App\Modules\Inventario\Support\DompdfMaterialReporteRenderer;
use App\Modules\Inventario\Support\InventarioModule;
use Dompdf\Dompdf;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

/**
 * Submódulo 10.2 — Catálogo de materiales didácticos.
 */
final class MaterialesServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(MaterialDirectoryContract::class, EloquentMaterialDirectory::class);
        $this->app->bind(MaterialStockContract::class, EloquentMaterialStock::class);
        $this->app->bind(MaterialVentasUsageContract::class, StubMaterialVentasUsage::class);
        $this->app->bind(
            MaterialReporteRendererContract::class,
            class_exists(Dompdf::class)
                ? DompdfMaterialReporteRenderer::class
                : UnavailableMaterialReporteRenderer::class,
        );
    }

    public function boot(): void
    {
        foreach ([
            MaterialCreado::class,
            MaterialActualizado::class,
            MaterialPrecioActualizado::class,
            MaterialEstadoCambiado::class,
            MaterialStockAjustado::class,
            MaterialCategoriaCreada::class,
            MaterialCategoriaActualizada::class,
            MaterialCategoriaEstadoCambiado::class,
        ] as $event) {
            Event::listen($event, RecordMaterialAudit::class);
        }

        Route::middleware('api')
            ->prefix('api'.InventarioModule::MODULE_URL_MATERIALES)
            ->name('api.inventario.materiales.')
            ->group(__DIR__.'/../routes-materiales.php');
    }
}
