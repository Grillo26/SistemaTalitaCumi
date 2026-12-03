<?php

namespace App\Modules\Reportes\Support\Vencimientos;

use App\Models\User;
use App\Modules\InscripcionesAtenciones\Enums\TipoEntidadVigencia;
use App\Modules\InscripcionesAtenciones\Support\InscripcionPermission;
use App\Modules\InscripcionesAtenciones\Support\PaquetePermission;
use App\Modules\Reportes\Contracts\Vencimientos\VencimientoReporteRendererContract;

/**
 * Banderas `can` del reporte 9.3. Solo ocultan acciones; el backend revalida.
 */
final class VencimientoAbilities
{
    /**
     * @return array<string, mixed>
     */
    public static function for(User $user): array
    {
        return [
            'ver' => $user->can(VencimientoPermission::VER),
            'exportar' => $user->can(VencimientoPermission::EXPORTAR),
            'pdf' => app(VencimientoReporteRendererContract::class)->disponible(),
            'view_types' => [
                TipoEntidadVigencia::INSCRIPCION_SALA->value => $user->can(InscripcionPermission::VIEW),
                TipoEntidadVigencia::PAQUETE_SESIONES->value => $user->can(PaquetePermission::VIEW),
            ],
            'renew_types' => [
                TipoEntidadVigencia::INSCRIPCION_SALA->value => $user->can(InscripcionPermission::RENEW),
                TipoEntidadVigencia::PAQUETE_SESIONES->value => $user->can(PaquetePermission::RENEW),
            ],
        ];
    }
}
