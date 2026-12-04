<?php

use App\Modules\Reportes\Http\Controllers\Vencimientos\VencimientoExportController;
use App\Modules\Reportes\Http\Controllers\Vencimientos\VencimientoOpcionesController;
use App\Modules\Reportes\Http\Controllers\Vencimientos\VencimientoReporteController;
use App\Modules\Reportes\Support\Vencimientos\VencimientoPermission;
use Illuminate\Support\Facades\Route;
use Spatie\Permission\Middleware\PermissionMiddleware;

/*
|--------------------------------------------------------------------------
| Reportes y alertas — módulo 09, submódulo 03
|--------------------------------------------------------------------------
|
| Prefijo /api/reportes. El alcance por sucursal y los tipos permitidos se
| validan en la Query; los permisos se declaran aquí y se revalidan por acción.
|
*/

Route::get('/vencimientos', [VencimientoReporteController::class, 'index'])
    ->middleware(PermissionMiddleware::using(VencimientoPermission::VER, 'sanctum'))
    ->name('vencimientos.index');

Route::get('/vencimientos/opciones', [VencimientoOpcionesController::class, 'index'])
    ->middleware(PermissionMiddleware::using(VencimientoPermission::VER, 'sanctum'))
    ->name('vencimientos.opciones');

Route::get('/vencimientos/exportar', [VencimientoExportController::class, 'export'])
    ->middleware(PermissionMiddleware::using(VencimientoPermission::EXPORTAR, 'sanctum'))
    ->name('vencimientos.exportar');
