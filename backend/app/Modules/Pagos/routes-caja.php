<?php

use App\Modules\Pagos\Http\Controllers\Caja\CajaAlertaController;
use App\Modules\Pagos\Http\Controllers\Caja\CajaCierreController;
use App\Modules\Pagos\Http\Controllers\Caja\CajaController;
use App\Modules\Pagos\Http\Controllers\Caja\CajaGastoController;
use App\Modules\Pagos\Support\Caja\CajaPermission;
use Illuminate\Support\Facades\Route;
use Spatie\Permission\Middleware\PermissionMiddleware;

/*
|--------------------------------------------------------------------------
| Caja diaria y cierre — módulo 08, submódulo 03
|--------------------------------------------------------------------------
|
| Prefijo /api/pagos/caja. Las rutas estáticas van antes que {id}.
| El alcance por sucursal se valida en Queries y Actions.
|
*/

Route::get('/dia', [CajaController::class, 'dia'])
    ->middleware(PermissionMiddleware::using(CajaPermission::VIEW, 'sanctum'))
    ->name('dia');

Route::get('/alertas', [CajaAlertaController::class, 'index'])
    ->middleware(PermissionMiddleware::using(CajaPermission::VIEW, 'sanctum'))
    ->name('alertas');

Route::get('/gastos/motivos', [CajaGastoController::class, 'motivos'])
    ->middleware(PermissionMiddleware::using(CajaPermission::VIEW, 'sanctum'))
    ->name('gastos.motivos');

Route::get('/cierre/preview', [CajaCierreController::class, 'preview'])
    ->middleware(PermissionMiddleware::using(CajaPermission::CLOSE, 'sanctum'))
    ->name('cierre.preview');

Route::post('/abrir', [CajaController::class, 'abrir'])
    ->middleware(PermissionMiddleware::using(CajaPermission::OPEN, 'sanctum'))
    ->name('abrir');

Route::post('/cerrar', [CajaController::class, 'cerrar'])
    ->middleware(PermissionMiddleware::using(CajaPermission::CLOSE, 'sanctum'))
    ->name('cerrar');

Route::post('/reabrir', [CajaController::class, 'reabrir'])
    ->middleware(PermissionMiddleware::using(CajaPermission::REOPEN, 'sanctum'))
    ->name('reabrir');

Route::post('/gastos', [CajaGastoController::class, 'store'])
    ->middleware(PermissionMiddleware::using(CajaPermission::GASTO_REGISTRAR, 'sanctum'))
    ->name('gastos.store');

Route::post('/gastos/{id}/anular', [CajaGastoController::class, 'anular'])
    ->whereNumber('id')
    ->middleware(PermissionMiddleware::using(CajaPermission::GASTO_ANULAR, 'sanctum'))
    ->name('gastos.anular');

Route::get('/cierres', [CajaCierreController::class, 'index'])
    ->middleware(PermissionMiddleware::using(CajaPermission::VIEW, 'sanctum'))
    ->name('cierres.index');

Route::get('/cierres/{id}/acta', [CajaCierreController::class, 'acta'])
    ->whereNumber('id')
    ->middleware(PermissionMiddleware::using(CajaPermission::VIEW, 'sanctum'))
    ->name('cierres.acta');

Route::post('/cierres/{id}/acta/reimprimir', [CajaCierreController::class, 'reimprimir'])
    ->whereNumber('id')
    ->middleware(PermissionMiddleware::using(CajaPermission::ACTA_REIMPRIMIR, 'sanctum'))
    ->name('cierres.acta.reimprimir');

Route::get('/cierres/{id}/exportar', [CajaCierreController::class, 'exportar'])
    ->whereNumber('id')
    ->middleware(PermissionMiddleware::using(CajaPermission::EXPORT, 'sanctum'))
    ->name('cierres.exportar');

Route::get('/cierres/{id}', [CajaCierreController::class, 'show'])
    ->whereNumber('id')
    ->middleware(PermissionMiddleware::using(CajaPermission::VIEW, 'sanctum'))
    ->name('cierres.show');

Route::delete('/cierres/{id}', [CajaCierreController::class, 'destroy'])
    ->whereNumber('id')
    ->middleware(PermissionMiddleware::using(CajaPermission::VIEW, 'sanctum'))
    ->name('cierres.destroy');

Route::delete('/gastos/{id}', [CajaGastoController::class, 'destroy'])
    ->whereNumber('id')
    ->middleware(PermissionMiddleware::using(CajaPermission::GASTO_REGISTRAR, 'sanctum'))
    ->name('gastos.destroy');

Route::delete('/{id}', [CajaController::class, 'destroy'])
    ->whereNumber('id')
    ->middleware(PermissionMiddleware::using(CajaPermission::VIEW, 'sanctum'))
    ->name('destroy');
