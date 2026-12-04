<?php

use App\Modules\Inventario\Http\Controllers\Ventas\VentaAnulacionController;
use App\Modules\Inventario\Http\Controllers\Ventas\VentaController;
use App\Modules\Inventario\Http\Controllers\Ventas\VentaExportController;
use App\Modules\Inventario\Support\VentaPermission;
use Illuminate\Support\Facades\Route;
use Spatie\Permission\Middleware\PermissionMiddleware;

/*
|--------------------------------------------------------------------------
| Rutas del submódulo 10.3 — Venta de materiales y control de stock
|--------------------------------------------------------------------------
|
| Prefijo /api/inventario/ventas. Todas las rutas exigen Sanctum y un permiso
| concreto. El alcance por sucursal se valida en Queries y Actions.
| Las rutas estáticas van antes que {id}.
|
*/

Route::middleware('auth:sanctum')->group(function (): void {
    Route::get('/', [VentaController::class, 'index'])
        ->middleware(PermissionMiddleware::using(VentaPermission::VIEW, 'sanctum'))
        ->name('index');

    Route::get('/opciones', [VentaController::class, 'opciones'])
        ->middleware(PermissionMiddleware::using(VentaPermission::VIEW, 'sanctum'))
        ->name('opciones');

    Route::get('/exportar', [VentaExportController::class, 'export'])
        ->middleware(PermissionMiddleware::using(VentaPermission::EXPORT, 'sanctum'))
        ->name('exportar');

    Route::post('/', [VentaController::class, 'store'])
        ->middleware(PermissionMiddleware::using(VentaPermission::CREATE, 'sanctum'))
        ->name('store');

    Route::get('/{id}', [VentaController::class, 'show'])
        ->whereNumber('id')
        ->middleware(PermissionMiddleware::using(VentaPermission::VIEW, 'sanctum'))
        ->name('show');

    Route::delete('/{id}', [VentaController::class, 'destroy'])
        ->whereNumber('id')
        ->middleware(PermissionMiddleware::using(VentaPermission::VIEW, 'sanctum'))
        ->name('destroy');

    Route::get('/{id}/anulacion', [VentaAnulacionController::class, 'show'])
        ->whereNumber('id')
        ->middleware(PermissionMiddleware::using(VentaPermission::VIEW, 'sanctum'))
        ->name('anulacion.show');

    Route::post('/{id}/anulacion', [VentaAnulacionController::class, 'store'])
        ->whereNumber('id')
        ->middleware(PermissionMiddleware::using(VentaPermission::ANNUL, 'sanctum'))
        ->name('anulacion.store');
});
