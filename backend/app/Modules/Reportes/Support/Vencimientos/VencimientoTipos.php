<?php

namespace App\Modules\Reportes\Support\Vencimientos;

use App\Models\User;
use App\Modules\InscripcionesAtenciones\Enums\TipoEntidadVigencia;
use App\Modules\InscripcionesAtenciones\Support\InscripcionPermission;
use App\Modules\InscripcionesAtenciones\Support\PaquetePermission;

/**
 * Tipos de entidad que el usuario puede consultar en 9.3.
 */
final class VencimientoTipos
{
    /**
     * @return list<string>
     */
    public static function permitidos(User $actor): array
    {
        $tipos = [];

        if ($actor->can(InscripcionPermission::VIEW)) {
            $tipos[] = TipoEntidadVigencia::INSCRIPCION_SALA->value;
        }

        if ($actor->can(PaquetePermission::VIEW)) {
            $tipos[] = TipoEntidadVigencia::PAQUETE_SESIONES->value;
        }

        return $tipos;
    }
}
