<?php

namespace App\Modules\Pagos\Support\PlanCuotas;

use App\Models\User;
use App\Modules\Pagos\Support\PagoPermission;

/**
 * Banderas `can` de 08.05. Solo ocultan acciones; el backend revalida.
 */
final class PlanCuotasAbilities
{
    /**
     * @return array<string, bool>
     */
    public static function for(User $user): array
    {
        return [
            'view' => $user->can(PlanCuotasPermission::VIEW),
            'create' => $user->can(PlanCuotasPermission::CREATE),
            'edit' => $user->can(PlanCuotasPermission::EDIT),
            'annul' => $user->can(PlanCuotasPermission::ANNUL),
            'annul_quota' => $user->can(PlanCuotasPermission::QUOTA_ANNUL),
            'export' => $user->can(PlanCuotasPermission::EXPORT),
            'register_payment' => $user->can(PagoPermission::REGISTER),
            'view_contact' => $user->can('tutor.ver_contacto'),
            'pdf' => false,
        ];
    }
}
