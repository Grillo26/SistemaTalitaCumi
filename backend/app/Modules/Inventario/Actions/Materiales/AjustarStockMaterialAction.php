<?php

namespace App\Modules\Inventario\Actions\Materiales;

use App\Modules\Inventario\Contracts\MaterialStockContract;
use App\Modules\Inventario\Contracts\MaterialStockResultado;
use App\Modules\Inventario\Events\MaterialStockAjustado;
use App\Modules\Inventario\Exceptions\MaterialNotFoundException;
use App\Modules\Inventario\Models\MaterialDidactico;
use App\Modules\Inventario\Support\MaterialBranchScope;
use Illuminate\Support\Facades\DB;

/**
 * Ajustar manualmente el stock de una sucursal con motivo (10.2/RF-005).
 */
final class AjustarStockMaterialAction
{
    public function __construct(
        private readonly MaterialBranchScope $scope,
        private readonly MaterialStockContract $stock,
    ) {}

    /**
     * @param  array<string, mixed>  $attributes
     * @return array{material: MaterialDidactico, resultado: MaterialStockResultado}
     */
    public function __invoke(
        int $materialId,
        array $attributes,
        int $expectedVersion,
        int $actorId,
        bool $hasGlobalScope,
        ?string $ip,
    ): array {
        $sucursalId = (int) $attributes['sucursal_id'];
        $this->scope->assertAcceso($actorId, $sucursalId, $hasGlobalScope);

        return DB::transaction(function () use (
            $materialId,
            $attributes,
            $expectedVersion,
            $actorId,
            $sucursalId,
            $ip,
        ): array {
            $material = MaterialDidactico::query()->find($materialId);

            if ($material === null) {
                throw new MaterialNotFoundException($materialId);
            }

            $resultado = $this->stock->ajustar(
                materialId: $materialId,
                sucursalId: $sucursalId,
                stockNuevo: (int) $attributes['stock_nuevo'],
                motivo: (string) $attributes['motivo'],
                usuarioId: $actorId,
                expectedVersion: $expectedVersion,
            );

            $material->load('categoria');

            $before = ['stock' => $resultado->stockAnterior, 'version' => max(1, $resultado->version - 1)];
            $after = ['stock' => $resultado->stockNuevo, 'version' => $resultado->version];
            $movimiento = [
                'id' => $resultado->movimientoId,
                'material_id' => $materialId,
                'sucursal_id' => $sucursalId,
                'tipo' => 'ajuste',
                'cantidad' => $resultado->stockNuevo - $resultado->stockAnterior,
                'stock_anterior' => $resultado->stockAnterior,
                'stock_nuevo' => $resultado->stockNuevo,
                'motivo' => trim((string) $attributes['motivo']),
                'usuario_id' => $actorId,
            ];

            event(new MaterialStockAjustado(
                materialId: $materialId,
                sucursalId: $sucursalId,
                before: $before,
                after: $after,
                movimiento: $movimiento,
                actorId: $actorId,
                ip: $ip,
            ));

            return [
                'material' => $material->fresh(['categoria', 'stocks.sucursal']),
                'resultado' => $resultado,
            ];
        });
    }
}
