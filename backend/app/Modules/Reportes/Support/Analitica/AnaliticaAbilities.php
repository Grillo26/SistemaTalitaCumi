<?php

namespace App\Modules\Reportes\Support\Analitica;

use App\Models\User;
use App\Modules\Reportes\Contracts\Analitica\AnaliticaReporteRendererContract;

/**
 * Banderas `can` del reporte 9.4.
 */
final class AnaliticaAbilities
{
    /**
     * @return array<string, bool>
     */
    public static function for(User $user): array
    {
        return [
            'ver' => $user->can(AnaliticaPermission::VER),
            'exportar' => $user->can(AnaliticaPermission::EXPORTAR),
            'pdf' => app(AnaliticaReporteRendererContract::class)->disponible(),
        ];
    }
}
