<?php

namespace App\Modules\Pagos\Support\Anulaciones;

use App\Models\User;
use App\Modules\Pagos\Support\ComprobantePermission;

/**
 * Banderas `can` de 08.04. Solo ocultan acciones; el backend revalida
 * (08.04/RF-015, CA-008).
 */
final class AnulacionAbilities
{
    /**
     * @return array<string, bool>
     */
    public static function for(User $user): array
    {
        return [
            'annul' => $user->can(AnulacionPermission::ANNUL),
            'view' => $user->can(AnulacionPermission::VIEW),
            'export' => $user->can(AnulacionPermission::EXPORT),
            'view_receipt' => $user->can(ComprobantePermission::VIEW),
            'pdf' => false,
        ];
    }
}
