<?php

namespace App\Modules\Inventario\Listeners;

use App\Modules\Inventario\Events\ArticuloActualizado;
use App\Modules\Inventario\Events\ArticuloCreado;
use App\Modules\Inventario\Events\ArticuloDadoDeBaja;
use App\Modules\Inventario\Events\CategoriaActualizada;
use App\Modules\Inventario\Events\CategoriaCreada;
use App\Modules\Inventario\Events\CategoriaEstadoCambiado;
use App\Modules\Inventario\Events\ConteoRegistrado;
use App\Modules\Inventario\Exceptions\InventarioAuditUnavailableException;
use App\Modules\Inventario\Models\BitacoraEntry;
use App\Modules\Inventario\Support\InventarioAuditAction;
use App\Modules\Inventario\Support\InventarioModule;
use Throwable;

/**
 * Bitácora del inventario general (10.1/RF-013, RNF-012).
 *
 * Síncrona y fail-closed: si no se puede escribir, la operación se revierte.
 */
final class RecordInventarioAudit
{
    public function handle(
        ArticuloCreado|ArticuloActualizado|ConteoRegistrado|ArticuloDadoDeBaja|
        CategoriaCreada|CategoriaActualizada|CategoriaEstadoCambiado $event,
    ): void {
        $payload = match (true) {
            $event instanceof ArticuloCreado => [
                'entity' => InventarioModule::ENTITY_ARTICULO,
                'id' => $event->articuloId,
                'branch' => $event->snapshot['sucursal_id'] ?? null,
                'action' => InventarioAuditAction::CREATE,
                'before' => null,
                'after' => $event->snapshot,
                'reason' => null,
                'actor' => $event->actorId,
                'ip' => $event->ip,
            ],
            $event instanceof ArticuloActualizado => [
                'entity' => InventarioModule::ENTITY_ARTICULO,
                'id' => $event->articuloId,
                'branch' => $event->after['sucursal_id'] ?? null,
                'action' => InventarioAuditAction::UPDATE,
                'before' => $event->before,
                'after' => $event->after,
                'reason' => null,
                'actor' => $event->actorId,
                'ip' => $event->ip,
            ],
            $event instanceof ConteoRegistrado => [
                'entity' => InventarioModule::ENTITY_ARTICULO,
                'id' => $event->articuloId,
                'branch' => $event->after['sucursal_id'] ?? null,
                'action' => InventarioAuditAction::REGISTER_COUNT,
                'before' => $event->before,
                'after' => [
                    'articulo' => $event->after,
                    'conteo' => $event->conteo,
                ],
                'reason' => null,
                'actor' => $event->actorId,
                'ip' => $event->ip,
            ],
            $event instanceof ArticuloDadoDeBaja => [
                'entity' => InventarioModule::ENTITY_ARTICULO,
                'id' => $event->articuloId,
                'branch' => $event->after['sucursal_id'] ?? null,
                'action' => InventarioAuditAction::DEACTIVATE,
                'before' => $event->before,
                'after' => [
                    'articulo' => $event->after,
                    'conteo' => $event->conteo,
                ],
                'reason' => $event->motivo,
                'actor' => $event->actorId,
                'ip' => $event->ip,
                'critico' => true,
            ],
            $event instanceof CategoriaCreada => [
                'entity' => InventarioModule::ENTITY_CATEGORIA,
                'id' => $event->categoriaId,
                'branch' => null,
                'action' => InventarioAuditAction::CREATE,
                'before' => null,
                'after' => $event->snapshot,
                'reason' => null,
                'actor' => $event->actorId,
                'ip' => $event->ip,
            ],
            $event instanceof CategoriaActualizada => [
                'entity' => InventarioModule::ENTITY_CATEGORIA,
                'id' => $event->categoriaId,
                'branch' => null,
                'action' => InventarioAuditAction::UPDATE,
                'before' => $event->before,
                'after' => $event->after,
                'reason' => null,
                'actor' => $event->actorId,
                'ip' => $event->ip,
            ],
            $event instanceof CategoriaEstadoCambiado => [
                'entity' => InventarioModule::ENTITY_CATEGORIA,
                'id' => $event->categoriaId,
                'branch' => null,
                'action' => $event->activo
                    ? InventarioAuditAction::ACTIVATE
                    : InventarioAuditAction::CHANGE_STATUS_OFF,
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
                'critico' => $payload['critico'] ?? false,
            ]);
        } catch (Throwable $exception) {
            throw new InventarioAuditUnavailableException($exception);
        }
    }
}
