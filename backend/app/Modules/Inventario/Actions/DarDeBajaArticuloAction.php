<?php

namespace App\Modules\Inventario\Actions;

use App\Modules\Inventario\Enums\EstadoArticulo;
use App\Modules\Inventario\Events\ArticuloDadoDeBaja;
use App\Modules\Inventario\Exceptions\ArticuloNotFoundException;
use App\Modules\Inventario\Exceptions\ArticuloYaDeBajaException;
use App\Modules\Inventario\Exceptions\InventarioConcurrencyException;
use App\Modules\Inventario\Exceptions\SucursalNoAccesibleException;
use App\Modules\Inventario\Models\ArticuloInventario;
use App\Modules\Inventario\Models\ConteoInventario;
use App\Modules\Inventario\Rules\MotivoObligatorioRule;
use App\Modules\Inventario\Support\InventarioSnapshot;
use App\Modules\Organizacion\Contracts\UserBranchAccessContract;
use Illuminate\Support\Facades\DB;

/**
 * Dar de baja un artículo con motivo (10.1/RF-007, RN-005).
 *
 * La baja es terminal: deja cantidad en cero y agrega una fila inmutable
 * al historial con el motivo.
 */
final class DarDeBajaArticuloAction
{
    public function __construct(private readonly UserBranchAccessContract $access) {}

    /**
     * @param  array<string, mixed>  $attributes
     * @return array{articulo: ArticuloInventario, conteo: ConteoInventario}
     */
    public function __invoke(
        int $articuloId,
        array $attributes,
        int $expectedVersion,
        int $actorId,
        bool $hasGlobalScope,
        ?string $ip,
    ): array {
        return DB::transaction(function () use (
            $articuloId,
            $attributes,
            $expectedVersion,
            $actorId,
            $hasGlobalScope,
            $ip,
        ): array {
            $articulo = ArticuloInventario::query()
                ->whereKey($articuloId)
                ->lockForUpdate()
                ->first();

            if ($articulo === null) {
                throw new ArticuloNotFoundException($articuloId);
            }

            if (! $hasGlobalScope && ! $this->access->puedeAcceder($actorId, $articulo->sucursal_id)) {
                throw new SucursalNoAccesibleException;
            }

            if ((int) $articulo->version !== $expectedVersion) {
                throw new InventarioConcurrencyException('artículo');
            }

            if (EstadoArticulo::esBaja((string) $articulo->estado)) {
                throw new ArticuloYaDeBajaException;
            }

            $motivo = MotivoObligatorioRule::require(
                isset($attributes['motivo']) ? (string) $attributes['motivo'] : null,
                'El motivo de la baja es obligatorio.',
            );

            $before = InventarioSnapshot::articulo($articulo);
            $fecha = now()->toDateString();

            $conteo = ConteoInventario::query()->create([
                'articulo_id' => $articulo->id,
                'cantidad' => 0,
                'estado' => EstadoArticulo::DE_BAJA->value,
                'fecha' => $fecha,
                'observaciones' => null,
                'motivo' => $motivo,
                'usuario_id' => $actorId,
            ]);

            $articulo->cantidad = 0;
            $articulo->estado = EstadoArticulo::DE_BAJA->value;
            $articulo->ultimo_conteo = $fecha;
            $articulo->version = (int) $articulo->version + 1;
            $articulo->save();

            $articulo->load(['sucursal', 'categoria']);
            $conteo->load('usuario');

            event(new ArticuloDadoDeBaja(
                articuloId: $articulo->id,
                conteoId: $conteo->id,
                before: $before,
                after: InventarioSnapshot::articulo($articulo),
                conteo: InventarioSnapshot::conteo($conteo),
                motivo: $motivo,
                actorId: $actorId,
                ip: $ip,
            ));

            return [
                'articulo' => $articulo->fresh(['sucursal', 'categoria']),
                'conteo' => $conteo->fresh('usuario'),
            ];
        });
    }
}
