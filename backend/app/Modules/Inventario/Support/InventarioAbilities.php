<?php

namespace App\Modules\Inventario\Support;

use App\Models\User;
use App\Modules\Inventario\Contracts\InventarioReporteRendererContract;
use App\Modules\Inventario\Enums\EstadoArticulo;
use App\Modules\Inventario\Models\ArticuloInventario;

/**
 * Banderas `can` de la UI (10.1/RF-012).
 *
 * La seguridad real se valida en el backend; estas banderas solo ocultan
 * acciones no permitidas.
 */
final class InventarioAbilities
{
    /**
     * @return array<string, bool>
     */
    public static function for(User $user): array
    {
        return [
            'view' => $user->can(InventarioPermission::VIEW),
            'create' => $user->can(InventarioPermission::CREATE),
            'update' => $user->can(InventarioPermission::UPDATE),
            'register_count' => $user->can(InventarioPermission::REGISTER_COUNT),
            'deactivate' => $user->can(InventarioPermission::DEACTIVATE),
            'export' => $user->can(InventarioPermission::EXPORT),
            'pdf' => app(InventarioReporteRendererContract::class)->disponible(),
            'manage_categories' => $user->can(InventarioPermission::CATEGORY_ADMIN),
        ];
    }

    /**
     * @return array{update: bool, register_count: bool, deactivate: bool}
     */
    public static function forArticulo(User $user, ArticuloInventario $articulo): array
    {
        $activo = ! EstadoArticulo::esBaja((string) $articulo->estado);

        return [
            'update' => $activo && $user->can(InventarioPermission::UPDATE),
            'register_count' => $activo && $user->can(InventarioPermission::REGISTER_COUNT),
            'deactivate' => $activo && $user->can(InventarioPermission::DEACTIVATE),
        ];
    }

    /**
     * @return array{view: bool, create: bool, update: bool, change_status: bool, delete: bool}
     */
    public static function forCategoria(User $user): array
    {
        $manage = $user->can(InventarioPermission::CATEGORY_ADMIN);

        return [
            'view' => $manage,
            'create' => $manage,
            'update' => $manage,
            'change_status' => $manage,
            'delete' => false,
        ];
    }
}
