<?php

namespace App\Modules\Inventario\Support;

use App\Models\User;
use App\Modules\Inventario\Contracts\MaterialReporteRendererContract;
use App\Modules\Inventario\Models\MaterialDidactico;

/**
 * Banderas `can` del catálogo de materiales (10.2/RF-012).
 */
final class MaterialAbilities
{
    /**
     * @return array<string, bool>
     */
    public static function for(User $user): array
    {
        return [
            'view' => $user->can(MaterialPermission::VIEW),
            'create' => $user->can(MaterialPermission::CREATE),
            'update' => $user->can(MaterialPermission::UPDATE),
            'change_price' => $user->can(MaterialPermission::CHANGE_PRICE),
            'adjust_stock' => $user->can(MaterialPermission::ADJUST_STOCK),
            'change_status' => $user->can(MaterialPermission::CHANGE_STATUS),
            'export' => $user->can(MaterialPermission::EXPORT),
            'pdf' => app(MaterialReporteRendererContract::class)->disponible(),
            'manage_categories' => $user->can(MaterialPermission::CATEGORY_ADMIN),
        ];
    }

    /**
     * @return array{update: bool, change_price: bool, adjust_stock: bool, change_status: bool, delete: bool}
     */
    public static function forMaterial(
        User $user,
        MaterialDidactico $material,
        bool $tieneVentas,
    ): array {
        return [
            'update' => ! $tieneVentas && $user->can(MaterialPermission::UPDATE),
            'change_price' => $user->can(MaterialPermission::CHANGE_PRICE),
            'adjust_stock' => $user->can(MaterialPermission::ADJUST_STOCK),
            'change_status' => $user->can(MaterialPermission::CHANGE_STATUS),
            'delete' => false,
        ];
    }

    /**
     * @return array{view: bool, create: bool, update: bool, change_status: bool, delete: bool}
     */
    public static function forCategoria(User $user): array
    {
        $manage = $user->can(MaterialPermission::CATEGORY_ADMIN);

        return [
            'view' => $manage,
            'create' => $manage,
            'update' => $manage,
            'change_status' => $manage,
            'delete' => false,
        ];
    }
}
