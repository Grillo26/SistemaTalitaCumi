<?php

namespace App\Modules\Inventario\Support;

use App\Models\User;
use App\Modules\Inventario\Contracts\VentaReporteRendererContract;
use App\Modules\Inventario\Models\VentaMaterial;

/**
 * Banderas `can` de ventas de materiales (10.3/RF-007, RF-009).
 */
final class VentaAbilities
{
    /**
     * @return array<string, bool>
     */
    public static function for(User $user): array
    {
        return [
            'view' => $user->can(VentaPermission::VIEW),
            'create' => $user->can(VentaPermission::CREATE),
            'annul' => $user->can(VentaPermission::ANNUL),
            'export' => $user->can(VentaPermission::EXPORT),
            'pdf' => app(VentaReporteRendererContract::class)->disponible(),
        ];
    }

    /**
     * @return array{view: bool, annul: bool}
     */
    public static function forVenta(User $user, VentaMaterial $venta): array
    {
        $anulable = $venta->estado->value === 'pagada'
            && $venta->pagos->contains(static fn ($pago): bool => $pago->estado->value === 'vigente');

        return [
            'view' => $user->can(VentaPermission::VIEW),
            'annul' => $anulable && $user->can(VentaPermission::ANNUL),
        ];
    }
}
