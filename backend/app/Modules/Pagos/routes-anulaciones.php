<?php

use App\Modules\Pagos\Http\Controllers\Anulaciones\AnulacionListadoController;
use App\Modules\Pagos\Http\Controllers\Anulaciones\AnulacionPagoController;
use App\Modules\Pagos\Support\Anulaciones\AnulacionPermission;
use App\Modules\Pagos\Support\PagoPermission;
use Illuminate\Support\Facades\Route;
use Spatie\Permission\Middleware\PermissionMiddleware;

/*
|--------------------------------------------------------------------------
| Anulación de pagos — módulo 08, submódulo 04
|--------------------------------------------------------------------------
|
| Prefijo /api/pagos. Las rutas estáticas van antes que {pago}. El alcance
| por sucursal se valida en Queries y Actions.
|
*/

Route::get('/anulaciones/opciones', [AnulacionListadoController::class, 'opciones'])
    ->middleware(PermissionMiddleware::using(AnulacionPermission::VIEW, 'sanctum'))
    ->name('anulaciones.opciones');

Route::get('/anulaciones/exportar', [AnulacionListadoController::class, 'exportar'])
    ->middleware(PermissionMiddleware::using(AnulacionPermission::EXPORT, 'sanctum'))
    ->name('anulaciones.exportar');

Route::get('/anulaciones', [AnulacionListadoController::class, 'index'])
    ->middleware(PermissionMiddleware::using(AnulacionPermission::VIEW, 'sanctum'))
    ->name('anulaciones.index');

Route::get('/{pago}/anulacion', [AnulacionPagoController::class, 'show'])
    ->whereNumber('pago')
    ->middleware(PermissionMiddleware::using(PagoPermission::VIEW, 'sanctum'))
    ->name('anulacion.show');

Route::post('/{pago}/anulacion', [AnulacionPagoController::class, 'store'])
    ->whereNumber('pago')
    ->middleware(PermissionMiddleware::using(AnulacionPermission::ANNUL, 'sanctum'))
    ->name('anulacion.store');
