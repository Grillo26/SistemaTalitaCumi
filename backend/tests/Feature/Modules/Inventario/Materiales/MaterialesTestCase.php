<?php

namespace Tests\Feature\Modules\Inventario\Materiales;

use App\Modules\Inventario\Contracts\MaterialVentasUsageContract;
use App\Modules\Inventario\Models\MaterialCategoria;
use App\Modules\Inventario\Models\MaterialDidactico;
use App\Modules\Inventario\Models\MaterialStockSucursal;
use App\Modules\Organizacion\Models\Branch;
use Tests\Feature\Modules\Inventario\InventarioTestCase;

abstract class MaterialesTestCase extends InventarioTestCase
{
    protected function materialCategoria(string $nombre = 'Cuadernillos'): MaterialCategoria
    {
        return MaterialCategoria::query()->where('nombre', $nombre)->firstOrFail();
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    protected function material(array $overrides = []): MaterialDidactico
    {
        return MaterialDidactico::factory()->create(array_merge([
            'categoria_id' => $this->materialCategoria()->id,
        ], $overrides));
    }

    protected function stock(
        MaterialDidactico $material,
        Branch $branch,
        int $stock = 0,
        int $version = 1,
    ): MaterialStockSucursal {
        return MaterialStockSucursal::factory()->create([
            'material_id' => $material->id,
            'sucursal_id' => $branch->id,
            'stock' => $stock,
            'version' => $version,
        ]);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    protected function materialPayload(MaterialCategoria $categoria, Branch $branch, array $overrides = []): array
    {
        return array_merge([
            'categoria_id' => $categoria->id,
            'nombre' => 'Cuadernillo de prueba',
            'descripcion' => 'Material de prueba',
            'precio' => '25.50',
            'stock_minimo' => 2,
            'activo' => true,
            'stocks' => [
                ['sucursal_id' => $branch->id, 'stock' => 5],
            ],
        ], $overrides);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    protected function precioPayload(array $overrides = []): array
    {
        return array_merge([
            'precio' => '30.00',
            'vigente_desde' => now()->toDateString(),
            'motivo' => 'Actualización de precio',
            'version' => 1,
        ], $overrides);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    protected function stockPayload(Branch $branch, array $overrides = []): array
    {
        return array_merge([
            'sucursal_id' => $branch->id,
            'stock_nuevo' => 8,
            'motivo' => 'Ajuste de prueba',
            'version' => 1,
        ], $overrides);
    }

    protected function fakeVentas(bool $tiene): void
    {
        $this->app->instance(
            MaterialVentasUsageContract::class,
            new class($tiene) implements MaterialVentasUsageContract
            {
                public function __construct(private readonly bool $tiene) {}

                public function tieneVentas(int $materialId): bool
                {
                    return $this->tiene;
                }

                public function conteoVentas(int $materialId): int
                {
                    return $this->tiene ? 1 : 0;
                }

                /**
                 * @param  list<int>  $materialIds
                 * @return array<int, bool>
                 */
                public function tieneVentasEn(array $materialIds): array
                {
                    $resultado = [];

                    foreach ($materialIds as $materialId) {
                        $resultado[(int) $materialId] = $this->tiene;
                    }

                    return $resultado;
                }
            },
        );
    }
}
