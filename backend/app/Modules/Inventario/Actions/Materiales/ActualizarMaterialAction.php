<?php

namespace App\Modules\Inventario\Actions\Materiales;

use App\Modules\Inventario\Contracts\MaterialVentasUsageContract;
use App\Modules\Inventario\Events\MaterialActualizado;
use App\Modules\Inventario\Exceptions\MaterialCategoriaInactivaException;
use App\Modules\Inventario\Exceptions\MaterialCategoriaNotFoundException;
use App\Modules\Inventario\Exceptions\MaterialConcurrencyException;
use App\Modules\Inventario\Exceptions\MaterialConVentasEdicionBloqueadaException;
use App\Modules\Inventario\Exceptions\MaterialNotFoundException;
use App\Modules\Inventario\Models\MaterialCategoria;
use App\Modules\Inventario\Models\MaterialDidactico;
use App\Modules\Inventario\Rules\NombreNormalizadoRule;
use App\Modules\Inventario\Rules\StockMaterialRule;
use App\Modules\Inventario\Support\MaterialBranchScope;
use App\Modules\Inventario\Support\MaterialSnapshot;
use App\Modules\Inventario\Support\MaterialUniquenessGuard;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

/**
 * Editar datos descriptivos de un material (10.2/RF-006, RN-004).
 */
final class ActualizarMaterialAction
{
    public function __construct(
        private readonly MaterialBranchScope $scope,
        private readonly MaterialUniquenessGuard $uniqueness,
        private readonly MaterialVentasUsageContract $ventas,
    ) {}

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function __invoke(
        int $materialId,
        array $attributes,
        int $expectedVersion,
        int $actorId,
        bool $hasGlobalScope,
        ?string $ip,
    ): MaterialDidactico {
        $this->scope->assertTieneAlcance($actorId, $hasGlobalScope);

        return DB::transaction(function () use (
            $materialId,
            $attributes,
            $expectedVersion,
            $actorId,
            $ip,
        ): MaterialDidactico {
            $material = MaterialDidactico::query()
                ->whereKey($materialId)
                ->lockForUpdate()
                ->first();

            if ($material === null) {
                throw new MaterialNotFoundException($materialId);
            }

            if ((int) $material->version !== $expectedVersion) {
                throw new MaterialConcurrencyException('material');
            }

            $nombre = NombreNormalizadoRule::normalize((string) $attributes['nombre']);
            $categoriaId = (int) $attributes['categoria_id'];
            $descripcion = $this->nullableString($attributes['descripcion'] ?? null);
            $stockMinimo = StockMaterialRule::assertValido($attributes['stock_minimo'] ?? 0);
            $tieneVentas = $this->ventas->tieneVentas($material->id);

            $cambios = [];
            if ($nombre !== (string) $material->nombre) {
                $cambios[] = 'nombre';
            }
            if ($categoriaId !== (int) $material->categoria_id) {
                $cambios[] = 'categoria_id';
            }
            if ($descripcion !== $material->descripcion) {
                $cambios[] = 'descripcion';
            }
            if ($stockMinimo !== (int) $material->stock_minimo) {
                $cambios[] = 'stock_minimo';
            }

            if ($tieneVentas && $cambios !== []) {
                throw new MaterialConVentasEdicionBloqueadaException($cambios);
            }

            $categoria = MaterialCategoria::query()
                ->whereKey($categoriaId)
                ->lockForUpdate()
                ->first();

            if ($categoria === null) {
                throw new MaterialCategoriaNotFoundException($categoriaId);
            }

            if ($categoriaId !== (int) $material->categoria_id && ! $categoria->activo) {
                throw new MaterialCategoriaInactivaException;
            }

            $this->uniqueness->assertMaterialNombreAvailable($nombre, $material->id);

            $before = MaterialSnapshot::material($material);

            $material->nombre = $nombre;
            $material->categoria_id = $categoria->id;
            $material->descripcion = $descripcion;
            $material->stock_minimo = $stockMinimo;
            $material->version = (int) $material->version + 1;

            try {
                $material->save();
            } catch (QueryException $exception) {
                $this->uniqueness->translateUniqueViolation($exception);

                throw $exception;
            }

            $material->load('categoria');

            event(new MaterialActualizado(
                materialId: $material->id,
                before: $before,
                after: MaterialSnapshot::material($material),
                actorId: $actorId,
                ip: $ip,
            ));

            return $material->fresh('categoria');
        });
    }

    private function nullableString(mixed $value): ?string
    {
        $normalized = trim((string) $value);

        return $normalized === '' ? null : $normalized;
    }
}
