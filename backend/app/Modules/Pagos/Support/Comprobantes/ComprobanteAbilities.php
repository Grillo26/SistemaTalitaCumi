<?php

namespace App\Modules\Pagos\Support\Comprobantes;

use App\Models\User;
use App\Modules\Pagos\Contracts\Comprobantes\ComprobanteRendererContract;
use App\Modules\Pagos\Support\ComprobantePermission;

/**
 * Banderas `can` de comprobantes. Solo ocultan acciones; el backend revalida.
 */
final class ComprobanteAbilities
{
    /**
     * @return array<string, bool>
     */
    public static function for(User $user): array
    {
        return [
            'view' => $user->can(ComprobantePermission::VIEW),
            'reprint' => $user->can(ComprobantePermission::REPRINT),
            'list' => $user->can(ComprobantePermission::LIST),
            'export_lote' => false,
            'pdf' => app(ComprobanteRendererContract::class)->disponible(),
            'delete' => false,
        ];
    }
}
