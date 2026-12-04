<?php

use App\Modules\Inventario\Http\Controllers\ArticuloBajaController;
use App\Modules\Inventario\Http\Controllers\ArticuloController;
use App\Modules\Inventario\Http\Controllers\ArticuloExportController;
use App\Modules\Inventario\Http\Controllers\CategoriaController;
use App\Modules\Inventario\Http\Controllers\ConteoController;
use App\Modules\Inventario\Http\Controllers\ConteoExportController;
use App\Modules\Inventario\Http\Controllers\InventarioOpcionesController;
use App\Modules\Inventario\Support\InventarioPermission;
use Illuminate\Support\Facades\Route;
use Spatie\Permission\Middleware\PermissionMiddleware;

/*
|--------------------------------------------------------------------------
| Rutas del submódulo 10.1 — Inventario general
|--------------------------------------------------------------------------
|
| Prefijo /api/inventario/general. Todas las rutas exigen Sanctum y un
| permiso concreto. El alcance por sucursal se valida en Queries y Actions.
| Las rutas estáticas van antes que {id}.
|
*/

Route::middleware('auth:sanctum')->group(function (): void {
    Route::get('/opciones', [InventarioOpcionesController::class, 'show'])
        ->middleware(PermissionMiddleware::using(InventarioPermission::VIEW, 'sanctum'))
        ->name('opciones');

    Route::prefix('articulos')->name('articulos.')->group(function (): void {
        Route::get('/', [ArticuloController::class, 'index'])
            ->middleware(PermissionMiddleware::using(InventarioPermission::VIEW, 'sanctum'))
            ->name('index');

        Route::get('/exportar', [ArticuloExportController::class, 'export'])
            ->middleware(PermissionMiddleware::using(InventarioPermission::EXPORT, 'sanctum'))
            ->name('exportar');

        Route::post('/', [ArticuloController::class, 'store'])
            ->middleware(PermissionMiddleware::using(InventarioPermission::CREATE, 'sanctum'))
            ->name('store');

        Route::get('/{id}', [ArticuloController::class, 'show'])
            ->whereNumber('id')
            ->middleware(PermissionMiddleware::using(InventarioPermission::VIEW, 'sanctum'))
            ->name('show');

        Route::patch('/{id}', [ArticuloController::class, 'update'])
            ->whereNumber('id')
            ->middleware(PermissionMiddleware::using(InventarioPermission::UPDATE, 'sanctum'))
            ->name('update');

        Route::delete('/{id}', [ArticuloController::class, 'destroy'])
            ->whereNumber('id')
            ->middleware(PermissionMiddleware::using(InventarioPermission::DEACTIVATE, 'sanctum'))
            ->name('destroy');

        Route::get('/{id}/historial', [ConteoController::class, 'index'])
            ->whereNumber('id')
            ->middleware(PermissionMiddleware::using(InventarioPermission::VIEW, 'sanctum'))
            ->name('historial.index');

        Route::get('/{id}/historial/exportar', [ConteoExportController::class, 'export'])
            ->whereNumber('id')
            ->middleware(PermissionMiddleware::using(InventarioPermission::EXPORT, 'sanctum'))
            ->name('historial.exportar');

        Route::post('/{id}/conteos', [ConteoController::class, 'store'])
            ->whereNumber('id')
            ->middleware(PermissionMiddleware::using(InventarioPermission::REGISTER_COUNT, 'sanctum'))
            ->name('conteos.store');

        Route::post('/{id}/baja', [ArticuloBajaController::class, 'store'])
            ->whereNumber('id')
            ->middleware(PermissionMiddleware::using(InventarioPermission::DEACTIVATE, 'sanctum'))
            ->name('baja');
    });

    Route::prefix('categorias')->name('categorias.')->group(function (): void {
        Route::get('/', [CategoriaController::class, 'index'])
            ->middleware(PermissionMiddleware::using(InventarioPermission::CATEGORY_ADMIN, 'sanctum'))
            ->name('index');

        Route::post('/', [CategoriaController::class, 'store'])
            ->middleware(PermissionMiddleware::using(InventarioPermission::CATEGORY_ADMIN, 'sanctum'))
            ->name('store');

        Route::get('/{id}', [CategoriaController::class, 'show'])
            ->whereNumber('id')
            ->middleware(PermissionMiddleware::using(InventarioPermission::CATEGORY_ADMIN, 'sanctum'))
            ->name('show');

        Route::patch('/{id}', [CategoriaController::class, 'update'])
            ->whereNumber('id')
            ->middleware(PermissionMiddleware::using(InventarioPermission::CATEGORY_ADMIN, 'sanctum'))
            ->name('update');

        Route::post('/{id}/activar', [CategoriaController::class, 'activate'])
            ->whereNumber('id')
            ->middleware(PermissionMiddleware::using(InventarioPermission::CATEGORY_ADMIN, 'sanctum'))
            ->name('activate');

        Route::post('/{id}/desactivar', [CategoriaController::class, 'deactivate'])
            ->whereNumber('id')
            ->middleware(PermissionMiddleware::using(InventarioPermission::CATEGORY_ADMIN, 'sanctum'))
            ->name('deactivate');

        Route::delete('/{id}', [CategoriaController::class, 'destroy'])
            ->whereNumber('id')
            ->middleware(PermissionMiddleware::using(InventarioPermission::CATEGORY_ADMIN, 'sanctum'))
            ->name('destroy');
    });
});
