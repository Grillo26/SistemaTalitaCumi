<?php

namespace App\Modules\Inventario\Listeners;

use App\Modules\Inventario\Events\VentaMaterialAnulada;
use App\Modules\Inventario\Events\VentaMaterialRegistrada;
use App\Modules\Inventario\Exceptions\InventarioAuditUnavailableException;
use App\Modules\Inventario\Models\BitacoraEntry;
use App\Modules\Inventario\Support\InventarioModule;
use App\Modules\Inventario\Support\VentaAuditAction;
use Throwable;

/**
 * Bitácora de ventas y anulaciones de materiales (10.3/RF-013, RNF-012).
 *
 * Síncrona y fail-closed: si no se puede auditar, la transacción completa se
 * revierte.
 */
final class RecordVentaMaterialAudit
{
    public function handle(VentaMaterialRegistrada|VentaMaterialAnulada $event): void
    {
        try {
            if ($event instanceof VentaMaterialRegistrada) {
                BitacoraEntry::query()->create([
                    'usuario_id' => $event->actorId,
                    'sucursal_id' => (int) ($event->snapshot['venta']['sucursal_id'] ?? 0) ?: null,
                    'accion' => VentaAuditAction::REGISTER,
                    'entidad' => InventarioModule::ENTITY_VENTA,
                    'entidad_id' => $event->ventaId,
                    'datos_anteriores' => null,
                    'datos_nuevos' => [
                        'venta' => $event->snapshot['venta'] ?? $event->snapshot,
                        'items' => $event->snapshot['items'] ?? [],
                        'pago' => $event->pago,
                    ],
                    'motivo' => null,
                    'ip' => $event->ip,
                    'modulo' => InventarioModule::AUDIT_MODULE,
                    'resultado' => 'exito',
                    'critico' => false,
                ]);

                return;
            }

            BitacoraEntry::query()->create([
                'usuario_id' => $event->actorId,
                'sucursal_id' => (int) ($event->snapshot['sucursal_id'] ?? 0) ?: null,
                'accion' => VentaAuditAction::ANNUL,
                'entidad' => InventarioModule::ENTITY_VENTA,
                'entidad_id' => $event->ventaId,
                'datos_anteriores' => $event->before,
                'datos_nuevos' => $event->snapshot,
                'motivo' => $event->snapshot['observaciones'] ?? $event->snapshot['motivo'] ?? null,
                'ip' => $event->ip,
                'modulo' => InventarioModule::AUDIT_MODULE,
                'resultado' => 'exito',
                'critico' => true,
            ]);
        } catch (Throwable $exception) {
            throw new InventarioAuditUnavailableException($exception);
        }
    }
}
