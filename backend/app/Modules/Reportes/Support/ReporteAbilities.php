<?php

namespace App\Modules\Reportes\Support;

use App\Models\User;
use App\Modules\Reportes\Contracts\Ingresos\IngresoReporteRendererContract;

/**
 * Banderas `can` del submódulo 09.1. Solo ocultan acciones; el backend
 * revalida cada permiso.
 */
final class ReporteAbilities
{
    /**
     * @return array<string, bool>
     */
    public static function for(User $user): array
    {
        return [
            'ver' => $user->can(ReportePermission::VER),
            'ver_semanal' => $user->can(ReportePermission::VER_SEMANAL),
            'ver_rango' => $user->can(ReportePermission::VER_RANGO),
            'ver_consolidado' => $user->can(ReportePermission::VER_CONSOLIDADO),
            'exportar' => $user->can(ReportePermission::EXPORT),
            'pdf' => app(IngresoReporteRendererContract::class)->disponible(),
        ];
    }
}
