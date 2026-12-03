<?php

namespace App\Modules\Reportes\Queries\Analitica;

use App\Models\User;
use App\Modules\CatalogoServicios\Contracts\CatalogoServiciosDirectoryContract;
use App\Modules\Organizacion\Contracts\BranchDirectoryContract;
use App\Modules\Profesionales\Contracts\ProfessionalDirectoryContract;
use App\Modules\Reportes\Support\Analitica\AnaliticaScopeResolver;
use App\Modules\Reportes\Support\ReportesSettings;
use Throwable;

/**
 * Opciones de filtros del reporte analítico 9.4.
 */
final class GetAnaliticaOpcionesQuery
{
    public function __construct(
        private readonly AnaliticaScopeResolver $scope,
        private readonly CatalogoServiciosDirectoryContract $catalogo,
        private readonly ProfessionalDirectoryContract $profesionales,
        private readonly BranchDirectoryContract $sucursales,
        private readonly ReportesSettings $settings,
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

        $sucursales = [];

        foreach ($this->sucursales->resumenes($scope['sucursalIds']) as $sucursal) {
            $sucursales[] = [
                'id' => $sucursal->id,
                'codigo' => $sucursal->codigo,
                'nombre' => $sucursal->nombre,
            ];
        }

        $servicios = array_map(
            static fn ($servicio): array => [
                'id' => $servicio->id,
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
            'sucursales' => $sucursales,
            'servicios' => $servicios,
            'profesionales' => array_map(
                static fn (int $id, string $nombre): array => [
                    'id' => $id,
                    'nombre_completo' => $nombre,
                ],
                array_keys($profesionales),
                array_values($profesionales),
            ),
            'agrupaciones' => [
                ['value' => 'servicio', 'label' => 'Por servicio'],
                ['value' => 'profesional', 'label' => 'Por profesional'],
                ['value' => 'sucursal', 'label' => 'Por sucursal'],
            ],
            'metricas' => [
                ['value' => 'ingresos_netos', 'label' => 'Ingresos netos'],
                ['value' => 'sesiones_atendidas', 'label' => 'Sesiones atendidas'],
            ],
            'max_rango_dias' => (int) config('reportes.max_rango_dias', 366),
            'hoy' => now($this->settings->zona())->toDateString(),
        ];
    }
}
