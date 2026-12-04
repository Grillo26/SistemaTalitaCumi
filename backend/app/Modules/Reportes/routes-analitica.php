<?php

use App\Modules\Reportes\Http\Controllers\Analitica\AnaliticaExportController;
use App\Modules\Reportes\Http\Controllers\Analitica\AnaliticaOpcionesController;
use App\Modules\Reportes\Http\Controllers\Analitica\AnaliticaReporteController;
use App\Modules\Reportes\Support\Analitica\AnaliticaPermission;
use Illuminate\Support\Facades\Route;
use Spatie\Permission\Middleware\PermissionMiddleware;

/*
|--------------------------------------------------------------------------
| Reportes y alertas — módulo 09, submódulo 04
|--------------------------------------------------------------------------
|
| Prefijo /api/reportes. El alcance por sucursal y los filtros se validan en
| la Query; los permisos se declaran aquí y se revalidan por acción.
|
*/

Route::get('/analitica', [AnaliticaReporteController::class, 'index'])
    ->middleware(PermissionMiddleware::using(AnaliticaPermission::VER, 'sanctum'))
    ->name('analitica.index');

Route::get('/analitica/opciones', [AnaliticaOpcionesController::class, 'index'])
    ->middleware(PermissionMiddleware::using(AnaliticaPermission::VER, 'sanctum'))
    ->name('analitica.opciones');

Route::get('/analitica/exportar', [AnaliticaExportController::class, 'export'])
    ->middleware(PermissionMiddleware::using(AnaliticaPermission::EXPORTAR, 'sanctum'))
    ->name('analitica.exportar');
