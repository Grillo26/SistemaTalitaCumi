<?php

namespace App\Modules\Inventario\Actions;

use App\Modules\Inventario\Events\ArticuloCreado;
use App\Modules\Inventario\Exceptions\CategoriaInactivaException;
use App\Modules\Inventario\Exceptions\CategoriaNotFoundException;
use App\Modules\Inventario\Exceptions\SucursalNoAccesibleException;
use App\Modules\Inventario\Models\ArticuloInventario;
use App\Modules\Inventario\Models\CategoriaInventario;
use App\Modules\Inventario\Models\ConteoInventario;
use App\Modules\Inventario\Rules\CantidadInventarioRule;
use App\Modules\Inventario\Rules\EstadoArticuloRule;
use App\Modules\Inventario\Rules\NombreNormalizadoRule;
use App\Modules\Inventario\Support\InventarioSnapshot;
use App\Modules\Inventario\Support\InventarioUniquenessGuard;
use App\Modules\Organizacion\Contracts\BranchDirectoryContract;
use App\Modules\Organizacion\Contracts\UserBranchAccessContract;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

/**
 * Crear un artículo del inventario general con su conteo inicial
 * (10.1/RF-001, CU-01).
 */
final class CrearArticuloAction
{
    public function __construct(
        private readonly UserBranchAccessContract $access,
        private readonly BranchDirectoryContract $branches,
        private readonly InventarioUniquenessGuard $uniqueness,
    ) {}

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function __invoke(
        array $attributes,
        int $actorId,
        bool $hasGlobalScope,
        ?string $ip,
    ): ArticuloInventario {
        $sucursalId = (int) $attributes['sucursal_id'];
        $categoriaId = (int) $attributes['categoria_id'];
        $nombre = NombreNormalizadoRule::normalize((string) $attributes['nombre']);
        $descripcion = $this->nullableString($attributes['descripcion'] ?? null);
        $unidad = $this->nullableString($attributes['unidad'] ?? null) ?? 'unidad';
        $cantidad = CantidadInventarioRule::assertValida($attributes['cantidad_inicial'] ?? 0);
        $estado = EstadoArticuloRule::assertContable($attributes['estado_inicial'] ?? null);

        if (! $hasGlobalScope && ! $this->access->puedeAcceder($actorId, $sucursalId)) {
            throw new SucursalNoAccesibleException;
        }

        return DB::transaction(function () use (
            $sucursalId,
            $categoriaId,
            $nombre,
            $descripcion,
            $unidad,
            $cantidad,
            $estado,
            $actorId,
            $ip,
        ): ArticuloInventario {
            $this->branches->asegurarActiva($sucursalId);

            $categoria = CategoriaInventario::query()
                ->whereKey($categoriaId)
                ->lockForUpdate()
                ->first();

            if ($categoria === null) {
                throw new CategoriaNotFoundException($categoriaId);
            }

            if (! $categoria->activo) {
                throw new CategoriaInactivaException;
            }

            $this->uniqueness->assertArticuloNombreAvailable($sucursalId, $nombre);

            $fecha = now()->toDateString();

            try {
                $articulo = ArticuloInventario::query()->create([
                    'sucursal_id' => $sucursalId,
                    'categoria_id' => $categoria->id,
                    'nombre' => $nombre,
                    'descripcion' => $descripcion,
                    'unidad' => $unidad,
                    'cantidad' => $cantidad,
                    'estado' => $estado,
                    'ultimo_conteo' => $fecha,
                    'version' => 1,
                ]);
            } catch (QueryException $exception) {
                $this->uniqueness->translateUniqueViolation($exception);

                throw $exception;
            }

            $conteo = ConteoInventario::query()->create([
                'articulo_id' => $articulo->id,
                'cantidad' => $cantidad,
                'estado' => $estado,
                'fecha' => $fecha,
                'observaciones' => 'Conteo inicial',
                'motivo' => null,
                'usuario_id' => $actorId,
            ]);

            $articulo->load(['sucursal', 'categoria']);

            $snapshot = InventarioSnapshot::articulo($articulo);
            $snapshot['conteo_inicial'] = InventarioSnapshot::conteo($conteo);

            event(new ArticuloCreado(
                articuloId: $articulo->id,
                snapshot: $snapshot,
                actorId: $actorId,
                ip: $ip,
            ));

            return $articulo->fresh(['sucursal', 'categoria']);
        });
    }

    private function nullableString(mixed $value): ?string
    {
        $normalized = trim((string) $value);

        return $normalized === '' ? null : $normalized;
    }
}
