<?php

use App\Modules\Reportes\Http\Controllers\Alertas\AlertaAtencionController;
use App\Modules\Reportes\Http\Controllers\Alertas\AlertaConfiguracionController;
use App\Modules\Reportes\Http\Controllers\Alertas\AlertaExportController;
use App\Modules\Reportes\Http\Controllers\Alertas\AlertaPanelController;
use App\Modules\Reportes\Support\Alertas\AlertaPermission;
use Illuminate\Support\Facades\Route;
use Spatie\Permission\Middleware\PermissionMiddleware;

/*
|--------------------------------------------------------------------------
| Reportes y alertas — módulo 09, submódulo 02
|--------------------------------------------------------------------------
|
| Prefijo /api/reportes. El alcance por sucursal se valida en la Query y en
| las Actions; los permisos se declaran aquí y se revalidan por operación.
|
*/

Route::get('/alertas', [AlertaPanelController::class, 'index'])
    ->middleware(PermissionMiddleware::using(AlertaPermission::VER, 'sanctum'))
    ->name('alertas.index');

Route::get('/alertas/exportar', [AlertaExportController::class, 'export'])
    ->middleware(PermissionMiddleware::using(AlertaPermission::EXPORTAR, 'sanctum'))
    ->name('alertas.exportar');

Route::post('/alertas/atender', [AlertaAtencionController::class, 'atender'])
    ->middleware(PermissionMiddleware::using(AlertaPermission::ATENDER, 'sanctum'))
    ->name('alertas.atender');

Route::post('/alertas/{id}/revertir', [AlertaAtencionController::class, 'revertir'])
    ->whereNumber('id')
    ->middleware(PermissionMiddleware::using(AlertaPermission::REVERTIR, 'sanctum'))
    ->name('alertas.revertir');

Route::get('/alertas/configuracion', [AlertaConfiguracionController::class, 'show'])
    ->middleware(PermissionMiddleware::using(AlertaPermission::CONFIGURAR, 'sanctum'))
    ->name('alertas.configuracion.show');

Route::patch('/alertas/configuracion', [AlertaConfiguracionController::class, 'update'])
    ->middleware(PermissionMiddleware::using(AlertaPermission::CONFIGURAR, 'sanctum'))
    ->name('alertas.configuracion.update');
