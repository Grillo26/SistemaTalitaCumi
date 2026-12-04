<?php

namespace App\Modules\Inventario\Actions;

use App\Modules\Inventario\Enums\EstadoArticulo;
use App\Modules\Inventario\Events\ConteoRegistrado;
use App\Modules\Inventario\Exceptions\ArticuloDeBajaException;
use App\Modules\Inventario\Exceptions\ArticuloNotFoundException;
use App\Modules\Inventario\Exceptions\InventarioConcurrencyException;
use App\Modules\Inventario\Exceptions\SucursalNoAccesibleException;
use App\Modules\Inventario\Models\ArticuloInventario;
use App\Modules\Inventario\Models\ConteoInventario;
use App\Modules\Inventario\Rules\CantidadInventarioRule;
use App\Modules\Inventario\Rules\EstadoArticuloRule;
use App\Modules\Inventario\Rules\FechaConteoRule;
use App\Modules\Inventario\Support\InventarioSnapshot;
use App\Modules\Organizacion\Contracts\UserBranchAccessContract;
use Illuminate\Support\Facades\DB;

/**
 * Registrar un conteo y actualizar la cantidad/estado vigentes
 * (10.1/RF-004, CU-02).
 */
final class RegistrarConteoAction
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
                throw new ArticuloDeBajaException;
            }

            $cantidad = CantidadInventarioRule::assertValida($attributes['cantidad'] ?? null);
            $estado = EstadoArticuloRule::assertContable($attributes['estado'] ?? null);
            $fecha = FechaConteoRule::assertValida(
                (string) $attributes['fecha'],
                $articulo->ultimo_conteo?->toDateString(),
            );
            $observaciones = $this->nullableString($attributes['observaciones'] ?? null);

            $before = InventarioSnapshot::articulo($articulo);

            $conteo = ConteoInventario::query()->create([
                'articulo_id' => $articulo->id,
                'cantidad' => $cantidad,
                'estado' => $estado,
                'fecha' => $fecha,
                'observaciones' => $observaciones,
                'motivo' => null,
                'usuario_id' => $actorId,
            ]);

            $articulo->cantidad = $cantidad;
            $articulo->estado = $estado;
            $articulo->ultimo_conteo = $fecha;
            $articulo->version = (int) $articulo->version + 1;
            $articulo->save();

            $articulo->load(['sucursal', 'categoria']);
            $conteo->load('usuario');

            event(new ConteoRegistrado(
                articuloId: $articulo->id,
                conteoId: $conteo->id,
                before: $before,
                after: InventarioSnapshot::articulo($articulo),
                conteo: InventarioSnapshot::conteo($conteo),
                actorId: $actorId,
                ip: $ip,
            ));

            return [
                'articulo' => $articulo->fresh(['sucursal', 'categoria']),
                'conteo' => $conteo->fresh('usuario'),
            ];
        });
    }

    private function nullableString(mixed $value): ?string
    {
        $normalized = trim((string) $value);

        return $normalized === '' ? null : $normalized;
    }
}
