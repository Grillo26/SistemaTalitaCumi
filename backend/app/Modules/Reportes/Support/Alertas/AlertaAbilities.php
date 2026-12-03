<?php

namespace App\Modules\Reportes\Support\Alertas;

use App\Models\User;
use App\Modules\Pacientes\Support\PacientesPermission;
use App\Modules\Reportes\Contracts\Alertas\AlertaReporteRendererContract;

/**
 * Banderas `can` del panel 9.2. Solo ocultan acciones; el backend revalida.
 */
final class AlertaAbilities
{
    /**
     * @return array<string, bool>
     */
    public static function for(User $user): array
    {
        return [
            'ver' => $user->can(AlertaPermission::VER),
            'atender' => $user->can(AlertaPermission::ATENDER),
            'revertir' => $user->can(AlertaPermission::REVERTIR),
            'exportar' => $user->can(AlertaPermission::EXPORTAR),
            'configurar' => $user->can(AlertaPermission::CONFIGURAR),
            'view_contact' => $user->can(PacientesPermission::TUTOR_VIEW_CONTACT),
            'pdf' => app(AlertaReporteRendererContract::class)->disponible(),
        ];
    }
}
