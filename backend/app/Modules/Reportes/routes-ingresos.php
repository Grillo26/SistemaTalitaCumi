<?php

use App\Modules\Reportes\Http\Controllers\Ingresos\IngresoDetalleController;
use App\Modules\Reportes\Http\Controllers\Ingresos\IngresoExportController;
use App\Modules\Reportes\Http\Controllers\Ingresos\IngresoReporteController;
use App\Modules\Reportes\Support\ReportePermission;
use Illuminate\Support\Facades\Route;
use Spatie\Permission\Middleware\PermissionMiddleware;

/*
|--------------------------------------------------------------------------
| Reportes y alertas — módulo 09, submódulo 01
|--------------------------------------------------------------------------
|
| Prefijo /api/reportes. El alcance por sucursal y el permiso del tipo de
| reporte se validan en Queries y Actions.
|
*/

Route::get('/ingresos', [IngresoReporteController::class, 'index'])
    ->middleware(PermissionMiddleware::using(ReportePermission::VER, 'sanctum'))
    ->name('ingresos.index');

Route::get('/ingresos/detalle', [IngresoDetalleController::class, 'index'])
    ->middleware(PermissionMiddleware::using(ReportePermission::VER, 'sanctum'))
    ->name('ingresos.detalle');

Route::get('/ingresos/exportar', [IngresoExportController::class, 'export'])
    ->middleware(PermissionMiddleware::using(ReportePermission::EXPORT, 'sanctum'))
    ->name('ingresos.exportar');
