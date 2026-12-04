<?php

namespace App\Modules\Inventario\Listeners;

use App\Modules\Inventario\Events\MaterialActualizado;
use App\Modules\Inventario\Events\MaterialCategoriaActualizada;
use App\Modules\Inventario\Events\MaterialCategoriaCreada;
use App\Modules\Inventario\Events\MaterialCategoriaEstadoCambiado;
use App\Modules\Inventario\Events\MaterialCreado;
use App\Modules\Inventario\Events\MaterialEstadoCambiado;
use App\Modules\Inventario\Events\MaterialPrecioActualizado;
use App\Modules\Inventario\Events\MaterialStockAjustado;
use App\Modules\Inventario\Exceptions\InventarioAuditUnavailableException;
use App\Modules\Inventario\Models\BitacoraEntry;
use App\Modules\Inventario\Support\InventarioModule;
use App\Modules\Inventario\Support\MaterialAuditAction;
use Throwable;

/**
 * Bitácora del catálogo de materiales (10.2/RF-013, RNF-012).
 */
final class RecordMaterialAudit
{
    public function handle(
        MaterialCreado|MaterialActualizado|MaterialPrecioActualizado|
        MaterialEstadoCambiado|MaterialStockAjustado|
        MaterialCategoriaCreada|MaterialCategoriaActualizada|MaterialCategoriaEstadoCambiado $event,
    ): void {
        $payload = match (true) {
            $event instanceof MaterialCreado => [
                'entity' => InventarioModule::ENTITY_MATERIAL,
                'id' => $event->materialId,
                'branch' => null,
                'action' => MaterialAuditAction::CREATE,
                'before' => null,
                'after' => [
                    'material' => $event->snapshot,
                    'precio_inicial' => $event->precio,
                    'stocks' => $event->stocks,
                ],
                'reason' => null,
                'actor' => $event->actorId,
                'ip' => $event->ip,
            ],
            $event instanceof MaterialActualizado => [
                'entity' => InventarioModule::ENTITY_MATERIAL,
                'id' => $event->materialId,
                'branch' => null,
                'action' => MaterialAuditAction::UPDATE,
                'before' => $event->before,
                'after' => $event->after,
                'reason' => null,
                'actor' => $event->actorId,
                'ip' => $event->ip,
            ],
            $event instanceof MaterialPrecioActualizado => [
                'entity' => InventarioModule::ENTITY_MATERIAL,
                'id' => $event->materialId,
                'branch' => null,
                'action' => MaterialAuditAction::CHANGE_PRICE,
                'before' => $event->before,
                'after' => [
                    'material' => $event->after,
                    'historial' => $event->historial,
                ],
                'reason' => $event->historial['motivo'] ?? null,
                'actor' => $event->actorId,
                'ip' => $event->ip,
            ],
            $event instanceof MaterialEstadoCambiado => [
                'entity' => InventarioModule::ENTITY_MATERIAL,
                'id' => $event->materialId,
                'branch' => null,
                'action' => $event->activo
                    ? MaterialAuditAction::ACTIVATE
                    : MaterialAuditAction::DEACTIVATE,
                'before' => $event->before,
                'after' => $event->after,
                'reason' => $event->motivo,
                'actor' => $event->actorId,
                'ip' => $event->ip,
            ],
            $event instanceof MaterialStockAjustado => [
                'entity' => InventarioModule::ENTITY_MATERIAL,
                'id' => $event->materialId,
                'branch' => $event->sucursalId,
                'action' => MaterialAuditAction::ADJUST_STOCK,
                'before' => $event->before,
                'after' => [
                    'stock' => $event->after,
                    'movimiento' => $event->movimiento,
                ],
                'reason' => $event->movimiento['motivo'] ?? null,
                'actor' => $event->actorId,
                'ip' => $event->ip,
            ],
            $event instanceof MaterialCategoriaCreada => [
                'entity' => InventarioModule::ENTITY_MATERIAL_CATEGORIA,
                'id' => $event->categoriaId,
                'branch' => null,
                'action' => MaterialAuditAction::CREATE,
                'before' => null,
                'after' => $event->snapshot,
                'reason' => null,
                'actor' => $event->actorId,
                'ip' => $event->ip,
            ],
            $event instanceof MaterialCategoriaActualizada => [
                'entity' => InventarioModule::ENTITY_MATERIAL_CATEGORIA,
                'id' => $event->categoriaId,
                'branch' => null,
                'action' => MaterialAuditAction::UPDATE,
                'before' => $event->before,
                'after' => $event->after,
                'reason' => null,
                'actor' => $event->actorId,
                'ip' => $event->ip,
            ],
            $event instanceof MaterialCategoriaEstadoCambiado => [
                'entity' => InventarioModule::ENTITY_MATERIAL_CATEGORIA,
                'id' => $event->categoriaId,
                'branch' => null,
                'action' => $event->activo
                    ? MaterialAuditAction::ACTIVATE
                    : MaterialAuditAction::DEACTIVATE,
                'before' => $event->before,
                'after' => $event->after,
                'reason' => $event->motivo,
                'actor' => $event->actorId,
                'ip' => $event->ip,
            ],
        };

        try {
            BitacoraEntry::query()->create([
                'usuario_id' => $payload['actor'],
                'sucursal_id' => $payload['branch'],
                'accion' => $payload['action'],
                'entidad' => $payload['entity'],
                'entidad_id' => $payload['id'],
                'datos_anteriores' => $payload['before'],
                'datos_nuevos' => $payload['after'],
                'motivo' => $payload['reason'],
                'ip' => $payload['ip'],
                'modulo' => InventarioModule::AUDIT_MODULE,
                'resultado' => 'exito',
                'critico' => false,
            ]);
        } catch (Throwable $exception) {
            throw new InventarioAuditUnavailableException($exception);
        }
    }
}
