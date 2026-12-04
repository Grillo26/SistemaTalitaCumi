<?php

namespace App\Modules\Inventario\Actions\Materiales;

use App\Modules\Inventario\Enums\TipoMovimientoStock;
use App\Modules\Inventario\Events\MaterialCreado;
use App\Modules\Inventario\Exceptions\MaterialCategoriaInactivaException;
use App\Modules\Inventario\Exceptions\MaterialCategoriaNotFoundException;
use App\Modules\Inventario\Exceptions\SucursalNoAccesibleException;
use App\Modules\Inventario\Models\MaterialCategoria;
use App\Modules\Inventario\Models\MaterialDidactico;
use App\Modules\Inventario\Models\MaterialPrecioHistorial;
use App\Modules\Inventario\Models\MaterialStockMovimiento;
use App\Modules\Inventario\Models\MaterialStockSucursal;
use App\Modules\Inventario\Rules\NombreNormalizadoRule;
use App\Modules\Inventario\Rules\PrecioMaterialRule;
use App\Modules\Inventario\Rules\StockMaterialRule;
use App\Modules\Inventario\Support\MaterialBranchScope;
use App\Modules\Inventario\Support\MaterialSnapshot;
use App\Modules\Inventario\Support\MaterialUniquenessGuard;
use App\Modules\Organizacion\Contracts\BranchDirectoryContract;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

/**
 * Crear un material didáctico con precio y stock inicial (10.2/RF-001).
 */
final class CrearMaterialAction
{
    public function __construct(
        private readonly MaterialBranchScope $scope,
        private readonly BranchDirectoryContract $branches,
        private readonly MaterialUniquenessGuard $uniqueness,
    ) {}

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function __invoke(
        array $attributes,
        int $actorId,
        bool $hasGlobalScope,
        ?string $ip,
    ): MaterialDidactico {
        $this->scope->assertTieneAlcance($actorId, $hasGlobalScope);

        $categoriaId = (int) $attributes['categoria_id'];
        $nombre = NombreNormalizadoRule::normalize((string) $attributes['nombre']);
        $descripcion = $this->nullableString($attributes['descripcion'] ?? null);
        $precio = PrecioMaterialRule::normalizar($attributes['precio'] ?? null);
        $stockMinimo = StockMaterialRule::assertValido($attributes['stock_minimo'] ?? 0);
        $activo = (bool) ($attributes['activo'] ?? true);
        $stocks = $this->normalizarStocks($attributes['stocks'] ?? [], $actorId, $hasGlobalScope);

        return DB::transaction(function () use (
            $categoriaId,
            $nombre,
            $descripcion,
            $precio,
            $stockMinimo,
            $activo,
            $stocks,
            $actorId,
            $ip,
        ): MaterialDidactico {
            $categoria = MaterialCategoria::query()
                ->whereKey($categoriaId)
                ->lockForUpdate()
                ->first();

            if ($categoria === null) {
                throw new MaterialCategoriaNotFoundException($categoriaId);
            }

            if (! $categoria->activo) {
                throw new MaterialCategoriaInactivaException;
            }

            $this->uniqueness->assertMaterialNombreAvailable($nombre);

            try {
                $material = MaterialDidactico::query()->create([
                    'categoria_id' => $categoria->id,
                    'nombre' => $nombre,
                    'descripcion' => $descripcion,
                    'precio' => $precio,
                    'stock_minimo' => $stockMinimo,
                    'activo' => $activo,
                    'version' => 1,
                ]);
            } catch (QueryException $exception) {
                $this->uniqueness->translateUniqueViolation($exception);

                throw $exception;
            }

            $historial = MaterialPrecioHistorial::query()->create([
                'material_id' => $material->id,
                'precio_anterior' => null,
                'precio_nuevo' => $precio,
                'vigente_desde' => now()->toDateString(),
                'motivo' => null,
                'usuario_id' => $actorId,
            ]);

            $stocksSnapshot = [];

            foreach ($stocks as $item) {
                $stock = MaterialStockSucursal::query()->create([
                    'material_id' => $material->id,
                    'sucursal_id' => $item['sucursal_id'],
                    'stock' => $item['stock'],
                    'version' => 1,
                ]);

                if ($item['stock'] > 0) {
                    MaterialStockMovimiento::query()->create([
                        'material_id' => $material->id,
                        'sucursal_id' => $item['sucursal_id'],
                        'tipo' => TipoMovimientoStock::INICIAL->value,
                        'cantidad' => $item['stock'],
                        'stock_anterior' => 0,
                        'stock_nuevo' => $item['stock'],
                        'motivo' => 'Stock inicial',
                        'referencia_tipo' => null,
                        'referencia_id' => null,
                        'usuario_id' => $actorId,
                    ]);
                }

                $stocksSnapshot[] = MaterialSnapshot::stock($stock);
            }

            $material->load(['categoria', 'stocks']);

            event(new MaterialCreado(
                materialId: $material->id,
                snapshot: MaterialSnapshot::material($material),
                precio: MaterialSnapshot::precio($historial),
                stocks: $stocksSnapshot,
                actorId: $actorId,
                ip: $ip,
            ));

            return $material->fresh(['categoria', 'stocks.sucursal']);
        });
    }

    /**
     * @param  array<int, array<string, mixed>>  $stocks
     * @return list<array{sucursal_id:int, stock:int}>
     */
    private function normalizarStocks(array $stocks, int $actorId, bool $hasGlobalScope): array
    {
        $resultado = [];
        $vistos = [];

        foreach ($stocks as $item) {
            $sucursalId = (int) ($item['sucursal_id'] ?? 0);
            $stock = StockMaterialRule::assertValido($item['stock'] ?? null);

            if ($sucursalId <= 0 || isset($vistos[$sucursalId])) {
                throw new SucursalNoAccesibleException;
            }

            $this->scope->assertAcceso($actorId, $sucursalId, $hasGlobalScope);
            $this->branches->asegurarActiva($sucursalId);

            $vistos[$sucursalId] = true;
            $resultado[] = ['sucursal_id' => $sucursalId, 'stock' => $stock];
        }

        if ($resultado === []) {
            throw new SucursalNoAccesibleException;
        }

        return $resultado;
    }

    private function nullableString(mixed $value): ?string
    {
        $normalized = trim((string) $value);

        return $normalized === '' ? null : $normalized;
    }
}
