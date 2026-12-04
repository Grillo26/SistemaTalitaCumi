<?php

namespace App\Modules\Reportes\Queries\Vencimientos;

use App\Models\User;
use App\Modules\CatalogoServicios\Contracts\CatalogoServiciosDirectoryContract;
use App\Modules\InscripcionesAtenciones\Enums\TipoEntidadVigencia;
use App\Modules\Profesionales\Contracts\ProfessionalDirectoryContract;
use App\Modules\Reportes\Support\Vencimientos\VencimientoScopeResolver;
use App\Modules\Reportes\Support\Vencimientos\VencimientoSettings;
use App\Modules\Reportes\Support\Vencimientos\VencimientoTipos;
use Throwable;

/**
 * Opciones de filtros del reporte 9.3.
 *
 * Las áreas y servicios salen del catálogo interno. Los profesionales se
 * limitan a las sucursales del alcance solicitado.
 */
final class GetVencimientoOpcionesQuery
{
    public function __construct(
        private readonly VencimientoScopeResolver $scope,
        private readonly VencimientoSettings $settings,
        private readonly CatalogoServiciosDirectoryContract $catalogo,
        private readonly ProfessionalDirectoryContract $profesionales,
    ) {}

    /**
     * @param  array<string, mixed>  $filtros
     * @return array<string, mixed>
     */
    public function __invoke(array $filtros, User $actor): array
    {
        $sucursalSolicitada = isset($filtros['sucursal_id']) && $filtros['sucursal_id'] !== ''
            ? (int) $filtros['sucursal_id']
            : null;

        $scope = ($this->scope)($actor, $sucursalSolicitada);
        $tipos = VencimientoTipos::permitidos($actor);

        $areas = array_map(
            static fn ($area): array => [
                'id' => $area->id,
                'nombre' => $area->nombre,
            ],
            $this->catalogo->areas(true),
        );

        $servicios = array_map(
            static fn ($servicio): array => [
                'id' => $servicio->id,
                'area_id' => $servicio->areaId,
                'nombre' => $servicio->nombre,
            ],
            $this->catalogo->servicios(null, null, true),
        );

        $profesionales = [];

        foreach ($scope['sucursalIds'] as $sucursalId) {
            try {
                foreach ($this->profesionales->nombresPorSucursal($sucursalId) as $id => $nombre) {
                    $profesionales[(int) $id] = (string) $nombre;
                }
            } catch (Throwable) {
                continue;
            }
        }

        ksort($profesionales);

        return [
            'tipos' => array_values(array_map(
                static fn (string $tipo): array => [
                    'value' => $tipo,
                    'label' => TipoEntidadVigencia::from($tipo)->label(),
                ],
                $tipos,
            )),
            'areas' => $areas,
            'servicios' => $servicios,
            'profesionales' => array_map(
                static fn (int $id, string $nombre): array => [
                    'id' => $id,
                    'nombre_completo' => $nombre,
                ],
                array_keys($profesionales),
                array_values($profesionales),
            ),
            'ventana_dias' => $this->settings->ventanaDias(),
            'hoy' => $this->settings->hoy(),
        ];
    }
}
