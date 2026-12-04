<?php

namespace App\Modules\Inventario\Providers;

use App\Modules\Inventario\Contracts\EloquentMaterialVentasUsage;
use App\Modules\Inventario\Contracts\EloquentVentaMaterialAnulacion;
use App\Modules\Inventario\Contracts\MaterialVentasUsageContract;
use App\Modules\Inventario\Contracts\VentaMaterialPayableEntity;
use App\Modules\Inventario\Contracts\VentaReporteRendererContract;
use App\Modules\Inventario\Events\VentaMaterialAnulada;
use App\Modules\Inventario\Events\VentaMaterialRegistrada;
use App\Modules\Inventario\Listeners\RecordVentaMaterialAudit;
use App\Modules\Inventario\Support\DompdfVentaReporteRenderer;
use App\Modules\Inventario\Support\InventarioModule;
use App\Modules\Inventario\Support\UnavailableVentaReporteRenderer;
use App\Modules\Pagos\Contracts\Anulaciones\VentaMaterialAnulacionContract;
use App\Modules\Pagos\Contracts\PayableEntityContract;
use Dompdf\Dompdf;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

/**
 * Submódulo 10.3 — Venta de materiales y control de stock.
 *
 * Conecta la venta con Pagos (entidad pagable), con 10.2 (bloqueo de edición
 * por ventas) y con 8.4 (anulación con reposición de stock).
 */
final class VentasServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(PayableEntityContract::class, VentaMaterialPayableEntity::class);
        $this->app->bind(MaterialVentasUsageContract::class, EloquentMaterialVentasUsage::class);
        $this->app->bind(VentaMaterialAnulacionContract::class, EloquentVentaMaterialAnulacion::class);
        $this->app->bind(
            VentaReporteRendererContract::class,
            class_exists(Dompdf::class)
                ? DompdfVentaReporteRenderer::class
                : UnavailableVentaReporteRenderer::class,
        );
    }

    public function boot(): void
    {
        Event::listen(VentaMaterialRegistrada::class, RecordVentaMaterialAudit::class);
        Event::listen(VentaMaterialAnulada::class, RecordVentaMaterialAudit::class);

        Route::middleware('api')
            ->prefix('api'.InventarioModule::MODULE_URL_VENTAS)
            ->name('api.inventario.ventas.')
            ->group(__DIR__.'/../routes-ventas.php');
    }
}
