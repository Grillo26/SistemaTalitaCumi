<?php

namespace App\Modules\Pagos\Listeners\Caja;

use App\Modules\Pagos\Events\Caja\CajaAbierta;
use App\Modules\Pagos\Events\Caja\CajaActaReimpresa;
use App\Modules\Pagos\Events\Caja\CajaCerrada;
use App\Modules\Pagos\Events\Caja\CajaGastoAnulado;
use App\Modules\Pagos\Events\Caja\CajaGastoRegistrado;
use App\Modules\Pagos\Events\Caja\CajaReabierta;
use App\Modules\Pagos\Exceptions\Caja\CajaAuditUnavailableException;
use App\Modules\Pagos\Models\BitacoraEntry;
use App\Modules\Pagos\Support\PagosModule;
use Throwable;

/**
 * Bitácora de caja (08.03/RF-016, RNF-012).
 *
 * Síncrona y fail-closed: si no se puede escribir, la transacción de la
 * operación se revierte. Los motivos libres van en `motivo`; los snapshots
 * solo llevan ids, fechas y montos.
 */
final class RecordCajaAudit
{
    public function handle(
        CajaAbierta|CajaGastoRegistrado|CajaGastoAnulado|CajaCerrada|CajaReabierta|CajaActaReimpresa $event,
    ): void {
        try {
            [$accion, $entidad, $entidadId, $sucursalId, $datos, $motivo, $critico] = match (true) {
                $event instanceof CajaAbierta => [
                    'ABRIR', PagosModule::ENTITY_CAJA, $event->cajaId, $event->sucursalId,
                    ['caja_id' => $event->cajaId, 'sucursal_id' => $event->sucursalId, 'fecha' => $event->fecha, 'monto_inicial' => $event->montoInicial],
                    null, false,
                ],
                $event instanceof CajaGastoRegistrado => [
                    'REGISTRAR_GASTO', PagosModule::ENTITY_GASTO_CAJA, $event->gastoId, $event->sucursalId,
                    ['gasto_id' => $event->gastoId, 'caja_id' => $event->cajaId, 'monto' => $event->monto, 'motivo_codigo' => $event->motivoCodigo],
                    null, false,
                ],
                $event instanceof CajaGastoAnulado => [
                    'ANULAR_GASTO', PagosModule::ENTITY_GASTO_CAJA, $event->gastoId, $event->sucursalId,
                    ['gasto_id' => $event->gastoId, 'caja_id' => $event->cajaId, 'monto' => $event->monto],
                    $event->motivoAnulacion, true,
                ],
                $event instanceof CajaCerrada => [
                    'CERRAR', PagosModule::ENTITY_CAJA, $event->cajaId, $event->sucursalId,
                    ['caja_id' => $event->cajaId, 'cierre_id' => $event->cierreId, 'version' => $event->version, 'fecha' => $event->fecha, 'diferencia' => $event->diferencia],
                    null, $event->critico,
                ],
                $event instanceof CajaReabierta => [
                    'REABRIR', PagosModule::ENTITY_CAJA, $event->cajaId, $event->sucursalId,
                    ['caja_id' => $event->cajaId, 'fecha' => $event->fecha],
                    $event->motivo, true,
                ],
                $event instanceof CajaActaReimpresa => [
                    'REIMPRIMIR_ACTA', PagosModule::ENTITY_CAJA, $event->cierreId, $event->sucursalId,
                    ['cierre_id' => $event->cierreId, 'version' => $event->version],
                    null, false,
                ],
            };

            BitacoraEntry::query()->create([
                'usuario_id' => $event->actorId,
                'sucursal_id' => $sucursalId,
                'accion' => $accion,
                'entidad' => $entidad,
                'entidad_id' => $entidadId,
                'datos_anteriores' => null,
                'datos_nuevos' => $datos,
                'motivo' => $motivo,
                'ip' => $event->ip,
                'modulo' => PagosModule::AUDIT_MODULE,
                'resultado' => 'exito',
                'critico' => $critico,
            ]);
        } catch (Throwable $exception) {
            throw new CajaAuditUnavailableException($exception);
        }
    }
}
