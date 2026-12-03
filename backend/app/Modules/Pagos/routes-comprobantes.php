<?php

use App\Modules\Pagos\Http\Controllers\Comprobantes\ComprobanteBusquedaController;
use App\Modules\Pagos\Http\Controllers\Comprobantes\ComprobanteController;
use App\Modules\Pagos\Http\Controllers\Comprobantes\ComprobantePdfController;
use App\Modules\Pagos\Http\Controllers\Comprobantes\ComprobantePorPagoController;
use App\Modules\Pagos\Support\ComprobantePermission;
use Illuminate\Support\Facades\Route;
use Spatie\Permission\Middleware\PermissionMiddleware;

/*
|--------------------------------------------------------------------------
| Comprobante de pago imprimible — módulo 08, submódulo 02
|--------------------------------------------------------------------------
|
| Prefijo /api/pagos/comprobantes. Las rutas estáticas van antes que {id}.
| El alcance por sucursal se valida en Queries y Actions.
|
*/

Route::get('/', [ComprobanteController::class, 'index'])
    ->middleware(PermissionMiddleware::using(ComprobantePermission::LIST, 'sanctum'))
    ->name('index');

Route::get('/buscar', [ComprobanteBusquedaController::class, 'buscar'])
    ->middleware(PermissionMiddleware::using(ComprobantePermission::VIEW, 'sanctum'))
    ->name('buscar');

Route::get('/por-pago/{pagoId}', [ComprobantePorPagoController::class, 'show'])
    ->whereNumber('pagoId')
    ->middleware(PermissionMiddleware::using(ComprobantePermission::VIEW, 'sanctum'))
    ->name('por-pago');

Route::get('/{id}/pdf', [ComprobantePdfController::class, 'original'])
    ->whereNumber('id')
    ->middleware(PermissionMiddleware::using(ComprobantePermission::VIEW, 'sanctum'))
    ->name('pdf');

Route::post('/{id}/reimprimir', [ComprobantePdfController::class, 'reimprimir'])
    ->whereNumber('id')
    ->middleware(PermissionMiddleware::using(ComprobantePermission::REPRINT, 'sanctum'))
    ->name('reimprimir');

Route::get('/{id}', [ComprobanteController::class, 'show'])
    ->whereNumber('id')
    ->middleware(PermissionMiddleware::using(ComprobantePermission::VIEW, 'sanctum'))
    ->name('show');

Route::delete('/{id}', [ComprobanteController::class, 'destroy'])
    ->whereNumber('id')
    ->middleware(PermissionMiddleware::using(ComprobantePermission::VIEW, 'sanctum'))
    ->name('destroy');
