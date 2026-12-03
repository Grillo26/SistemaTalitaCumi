<?php

use App\Modules\Pagos\Http\Controllers\PlanCuotas\CuotaController;
use App\Modules\Pagos\Http\Controllers\PlanCuotas\CuotaPagoController;
use App\Modules\Pagos\Http\Controllers\PlanCuotas\PlanCuotasAlertaController;
use App\Modules\Pagos\Http\Controllers\PlanCuotas\PlanCuotasController;
use App\Modules\Pagos\Http\Controllers\PlanCuotas\PlanCuotasExportController;
use App\Modules\Pagos\Support\PagoPermission;
use App\Modules\Pagos\Support\PlanCuotas\PlanCuotasPermission;
use Illuminate\Support\Facades\Route;
use Spatie\Permission\Middleware\PermissionMiddleware;

/*
|--------------------------------------------------------------------------
| Plan de cuotas — módulo 08, submódulo 05
|--------------------------------------------------------------------------
|
| Prefijo /api/pagos. Las rutas estáticas van antes que {id}/{plan}. El
| alcance por sucursal se valida en Queries y Actions.
|
*/

Route::get('/planes-cuotas/opciones', [PlanCuotasController::class, 'opciones'])
    ->middleware(PermissionMiddleware::using(PlanCuotasPermission::VIEW, 'sanctum'))
    ->name('planes-cuotas.opciones');

Route::get('/planes-cuotas/alertas', [PlanCuotasAlertaController::class, 'index'])
    ->middleware(PermissionMiddleware::using(PlanCuotasPermission::VIEW, 'sanctum'))
    ->name('planes-cuotas.alertas');

Route::get('/planes-cuotas/exportar', [PlanCuotasExportController::class, 'export'])
    ->middleware(PermissionMiddleware::using(PlanCuotasPermission::EXPORT, 'sanctum'))
    ->name('planes-cuotas.exportar');

Route::get('/planes-cuotas', [PlanCuotasController::class, 'index'])
    ->middleware(PermissionMiddleware::using(PlanCuotasPermission::VIEW, 'sanctum'))
    ->name('planes-cuotas.index');

Route::post('/planes-cuotas', [PlanCuotasController::class, 'store'])
    ->middleware(PermissionMiddleware::using(PlanCuotasPermission::CREATE, 'sanctum'))
    ->name('planes-cuotas.store');

Route::get('/planes-cuotas/{id}', [PlanCuotasController::class, 'show'])
    ->whereNumber('id')
    ->middleware(PermissionMiddleware::using(PlanCuotasPermission::VIEW, 'sanctum'))
    ->name('planes-cuotas.show');

Route::patch('/planes-cuotas/{id}', [PlanCuotasController::class, 'update'])
    ->whereNumber('id')
    ->middleware(PermissionMiddleware::using(PlanCuotasPermission::EDIT, 'sanctum'))
    ->name('planes-cuotas.update');

Route::post('/planes-cuotas/{id}/anular', [PlanCuotasController::class, 'anular'])
    ->whereNumber('id')
    ->middleware(PermissionMiddleware::using(PlanCuotasPermission::ANNUL, 'sanctum'))
    ->name('planes-cuotas.anular');

Route::delete('/planes-cuotas/{id}', [PlanCuotasController::class, 'destroy'])
    ->whereNumber('id')
    ->middleware(PermissionMiddleware::using(PlanCuotasPermission::VIEW, 'sanctum'))
    ->name('planes-cuotas.destroy');

Route::post('/planes-cuotas/{plan}/pagos', [CuotaPagoController::class, 'store'])
    ->whereNumber('plan')
    ->middleware(PermissionMiddleware::using(PagoPermission::REGISTER, 'sanctum'))
    ->name('planes-cuotas.pagos.store');

Route::post('/planes-cuotas/{plan}/cuotas/{cuota}/anular', [CuotaController::class, 'anular'])
    ->whereNumber('plan')
    ->whereNumber('cuota')
    ->middleware(PermissionMiddleware::using(PlanCuotasPermission::QUOTA_ANNUL, 'sanctum'))
    ->name('planes-cuotas.cuotas.anular');

Route::delete('/planes-cuotas/{plan}/cuotas/{cuota}', [CuotaController::class, 'destroy'])
    ->whereNumber('plan')
    ->whereNumber('cuota')
    ->middleware(PermissionMiddleware::using(PlanCuotasPermission::VIEW, 'sanctum'))
    ->name('planes-cuotas.cuotas.destroy');
