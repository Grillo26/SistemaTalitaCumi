<?php

namespace App\Modules\Reportes\Queries\Ingresos;

use App\Models\User;
use App\Modules\InscripcionesAtenciones\Contracts\EntidadesPendientesReporteContract;
use App\Modules\Organizacion\Contracts\BranchDirectoryContract;
use App\Modules\Pagos\Contracts\Ingresos\IngresosReporteContract;
use App\Modules\Reportes\Support\Ingresos\BuildIngresoReporte;
use App\Modules\Reportes\Support\Ingresos\IngresoPeriodoResolver;
use App\Modules\Reportes\Support\Ingresos\IngresoScopeResolver;
use App\Modules\Reportes\Support\ReportesSettings;
use Throwable;

/**
 * Reporte 9.1 — diario, semanal o por rango (RF-001, RF-002, RF-003, RF-007,
 * RF-010, RF-011, RF-012).
 *
 * Compone contratos de lectura de Pagos e Inscripciones; no escribe datos.
 */
final class GetIngresoReporteQuery
{
    public function __construct(
        private readonly IngresoScopeResolver $scope,
        private readonly IngresoPeriodoResolver $periodo,
        private readonly IngresosReporteContract $pagos,
        private readonly EntidadesPendientesReporteContract $entidades,
        private readonly BranchDirectoryContract $sucursales,
        private readonly ReportesSettings $settings,
        private readonly BuildIngresoReporte $builder,
    ) {}

    /**
     * @param  array<string, mixed>  $filtros
     * @return array<string, mixed>
     */
    public function __invoke(array $filtros, User $actor): array
    {
        $tipo = (string) ($filtros['tipo'] ?? 'diario');
        $sucursalId = isset($filtros['sucursal_id']) && $filtros['sucursal_id'] !== ''
            ? (int) $filtros['sucursal_id']
            : null;

        $scope = ($this->scope)($actor, $sucursalId, $tipo);
        $periodo = ($this->periodo)($filtros);
        $zona = $this->settings->zona();

        $pagos = $this->pagos->pagosAgrupados(
            $scope['sucursalIds'],
            $periodo->desde,
            $periodo->hastaDatos,
        );

        $anulaciones = $this->pagos->anulacionesAgrupadas(
            $scope['sucursalIds'],
            $periodo->desde,
            $periodo->hastaDatos,
            $zona,
        );

        $entidades = $this->entidades->conInicioEn(
            $scope['sucursalIds'],
            $periodo->desde,
            $periodo->hastaDatos,
        );

        $pagadoPorEntidad = $this->pagos->pagadoPorEntidad(
            array_map(static fn (array $entidad): array => [
                'tipo' => (string) $entidad['tipo_entidad'],
                'id' => (int) $entidad['entidad_id'],
            ], $entidades),
            $periodo->hastaDatos,
        );

        $sucursales = [];

        try {
            $sucursales = $this->sucursales->resumenes($scope['sucursalIds']);
        } catch (Throwable) {
            $sucursales = [];
        }

        return ($this->builder)(
            periodo: $periodo,
            scope: $scope,
            sucursales: $sucursales,
            medios: $this->pagos->medios(),
            pagos: $pagos,
            anulaciones: $anulaciones,
            entidades: $entidades,
            pagadoPorEntidad: $pagadoPorEntidad,
            centro: $this->settings->centro(),
            moneda: $this->settings->moneda(),
            simbolo: $this->settings->simboloMoneda(),
            generadoEn: now($zona)->toIso8601String(),
        );
    }
}
