<?php

namespace App\Modules\Pagos\Listeners;

use App\Modules\Pagos\Events\PagoAnulado;
use App\Modules\Pagos\Exceptions\Anulaciones\AnulacionAuditUnavailableException;
use App\Modules\Pagos\Models\BitacoraEntry;
use App\Modules\Pagos\Support\PagosModule;
use Throwable;

/**
 * Bitácora de anulación de pago (08.04/RF-009, RN-011, RNF-012).
 *
 * Síncrona y fail-closed: si no se puede auditar, la transacción completa se
 * revierte. Una fila por la sucursal del pago; las observaciones libres van en
 * `motivo`, nunca en los snapshots.
 */
final class RecordPagoAnulacionAudit
{
    public function handle(PagoAnulado $event): void
    {
        try {
            BitacoraEntry::query()->create([
                'usuario_id' => $event->actorId,
                'sucursal_id' => $event->sucursalId,
                'accion' => PagosModule::ACTION_ANULAR,
                'entidad' => PagosModule::ENTITY_PAGO,
                'entidad_id' => $event->pagoId,
                'datos_anteriores' => $event->anteriores,
                'datos_nuevos' => $event->nuevos,
                'motivo' => $event->observaciones ?? $event->motivoNombre,
                'ip' => $event->ip,
                'modulo' => PagosModule::AUDIT_MODULE,
                'resultado' => 'exito',
                'critico' => true,
            ]);
        } catch (Throwable $exception) {
            throw new AnulacionAuditUnavailableException($exception);
        }
    }
}
