<?php

namespace App\Modules\Pagos\Support\Caja;

use App\Models\User;
use App\Modules\Pagos\Contracts\Caja\ActaCajaRendererContract;

/**
 * Banderas `can` de caja. Solo ocultan acciones; el backend revalida cada una.
 */
final class CajaAbilities
{
    /**
     * @return array<string, bool>
     */
    public static function for(User $user): array
    {
        return [
            'view' => $user->can(CajaPermission::VIEW),
            'open' => $user->can(CajaPermission::OPEN),
            'close' => $user->can(CajaPermission::CLOSE),
            'reopen' => $user->can(CajaPermission::REOPEN),
            'gasto_registrar' => $user->can(CajaPermission::GASTO_REGISTRAR),
            'gasto_anular' => $user->can(CajaPermission::GASTO_ANULAR),
            'acta_reimprimir' => $user->can(CajaPermission::ACTA_REIMPRIMIR),
            'export' => $user->can(CajaPermission::EXPORT),
            'pdf' => app(ActaCajaRendererContract::class)->disponible(),
            'delete' => false,
        ];
    }
}
