<?php

use App\Modules\Inventario\Http\Controllers\Materiales\MaterialCategoriaController;
use App\Modules\Inventario\Http\Controllers\Materiales\MaterialController;
use App\Modules\Inventario\Http\Controllers\Materiales\MaterialesOpcionesController;
use App\Modules\Inventario\Http\Controllers\Materiales\MaterialEstadoController;
use App\Modules\Inventario\Http\Controllers\Materiales\MaterialExportController;
use App\Modules\Inventario\Http\Controllers\Materiales\MaterialPrecioController;
use App\Modules\Inventario\Http\Controllers\Materiales\MaterialStockController;
use App\Modules\Inventario\Support\MaterialPermission;
use Illuminate\Support\Facades\Route;
use Spatie\Permission\Middleware\PermissionMiddleware;

/*
|--------------------------------------------------------------------------
| Rutas del submódulo 10.2 — Catálogo de materiales
|--------------------------------------------------------------------------
|
| Prefijo /api/inventario/materiales. Todas las rutas exigen Sanctum y un
| permiso concreto. El alcance por sucursal se valida en Queries y Actions.
| Las rutas estáticas van antes que {id}.
|
*/

Route::middleware('auth:sanctum')->group(function (): void {
    Route::get('/', [MaterialController::class, 'index'])
        ->middleware(PermissionMiddleware::using(MaterialPermission::VIEW, 'sanctum'))
        ->name('index');

    Route::get('/opciones', [MaterialesOpcionesController::class, 'show'])
        ->middleware(PermissionMiddleware::using(MaterialPermission::VIEW, 'sanctum'))
        ->name('opciones');

    Route::get('/exportar', [MaterialExportController::class, 'export'])
        ->middleware(PermissionMiddleware::using(MaterialPermission::EXPORT, 'sanctum'))
        ->name('exportar');

    Route::post('/', [MaterialController::class, 'store'])
        ->middleware(PermissionMiddleware::using(MaterialPermission::CREATE, 'sanctum'))
        ->name('store');

    Route::get('/{id}', [MaterialController::class, 'show'])
        ->whereNumber('id')
        ->middleware(PermissionMiddleware::using(MaterialPermission::VIEW, 'sanctum'))
        ->name('show');

    Route::patch('/{id}', [MaterialController::class, 'update'])
        ->whereNumber('id')
        ->middleware(PermissionMiddleware::using(MaterialPermission::UPDATE, 'sanctum'))
        ->name('update');

    Route::delete('/{id}', [MaterialController::class, 'destroy'])
        ->whereNumber('id')
        ->middleware(PermissionMiddleware::using(MaterialPermission::CHANGE_STATUS, 'sanctum'))
        ->name('destroy');

    Route::get('/{id}/precios', [MaterialPrecioController::class, 'index'])
        ->whereNumber('id')
        ->middleware(PermissionMiddleware::using(MaterialPermission::VIEW, 'sanctum'))
        ->name('precios.index');

    Route::post('/{id}/precio', [MaterialPrecioController::class, 'store'])
        ->whereNumber('id')
        ->middleware(PermissionMiddleware::using(MaterialPermission::CHANGE_PRICE, 'sanctum'))
        ->name('precios.store');

    Route::get('/{id}/stock/movimientos', [MaterialStockController::class, 'index'])
        ->whereNumber('id')
        ->middleware(PermissionMiddleware::using(MaterialPermission::VIEW, 'sanctum'))
        ->name('stock.index');

    Route::post('/{id}/stock', [MaterialStockController::class, 'store'])
        ->whereNumber('id')
        ->middleware(PermissionMiddleware::using(MaterialPermission::ADJUST_STOCK, 'sanctum'))
        ->name('stock.store');

    Route::post('/{id}/activar', [MaterialEstadoController::class, 'activate'])
        ->whereNumber('id')
        ->middleware(PermissionMiddleware::using(MaterialPermission::CHANGE_STATUS, 'sanctum'))
        ->name('activate');

    Route::post('/{id}/desactivar', [MaterialEstadoController::class, 'deactivate'])
        ->whereNumber('id')
        ->middleware(PermissionMiddleware::using(MaterialPermission::CHANGE_STATUS, 'sanctum'))
        ->name('deactivate');

    Route::prefix('categorias')->name('categorias.')->group(function (): void {
        Route::get('/', [MaterialCategoriaController::class, 'index'])
            ->middleware(PermissionMiddleware::using(MaterialPermission::CATEGORY_ADMIN, 'sanctum'))
            ->name('index');

        Route::post('/', [MaterialCategoriaController::class, 'store'])
            ->middleware(PermissionMiddleware::using(MaterialPermission::CATEGORY_ADMIN, 'sanctum'))
            ->name('store');

        Route::get('/{id}', [MaterialCategoriaController::class, 'show'])
            ->whereNumber('id')
            ->middleware(PermissionMiddleware::using(MaterialPermission::CATEGORY_ADMIN, 'sanctum'))
            ->name('show');

        Route::patch('/{id}', [MaterialCategoriaController::class, 'update'])
            ->whereNumber('id')
            ->middleware(PermissionMiddleware::using(MaterialPermission::CATEGORY_ADMIN, 'sanctum'))
            ->name('update');

        Route::post('/{id}/activar', [MaterialCategoriaController::class, 'activate'])
            ->whereNumber('id')
            ->middleware(PermissionMiddleware::using(MaterialPermission::CATEGORY_ADMIN, 'sanctum'))
            ->name('activate');

        Route::post('/{id}/desactivar', [MaterialCategoriaController::class, 'deactivate'])
            ->whereNumber('id')
            ->middleware(PermissionMiddleware::using(MaterialPermission::CATEGORY_ADMIN, 'sanctum'))
            ->name('deactivate');

        Route::delete('/{id}', [MaterialCategoriaController::class, 'destroy'])
            ->whereNumber('id')
            ->middleware(PermissionMiddleware::using(MaterialPermission::CATEGORY_ADMIN, 'sanctum'))
            ->name('destroy');
    });
});
