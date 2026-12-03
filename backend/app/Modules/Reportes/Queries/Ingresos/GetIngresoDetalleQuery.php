<?php

namespace App\Modules\Reportes\Queries\Ingresos;

use App\Models\User;
use App\Modules\Pagos\Contracts\Ingresos\IngresosReporteContract;
use App\Modules\Reportes\Support\Ingresos\IngresoPeriodoResolver;
use App\Modules\Reportes\Support\Ingresos\IngresoScopeResolver;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/**
 * Detalle paginado de pagos del reporte 9.1 (RF-013).
 */
final class GetIngresoDetalleQuery
{
    public function __construct(
        private readonly IngresoScopeResolver $scope,
        private readonly IngresoPeriodoResolver $periodo,
        private readonly IngresosReporteContract $pagos,
    ) {}

    /**
     * @param  array<string, mixed>  $filtros
     */
    public function __invoke(
        array $filtros,
        User $actor,
        int $page = 1,
        int $perPage = 20,
    ): LengthAwarePaginator {
        $tipo = (string) ($filtros['tipo'] ?? 'diario');
        $sucursalId = isset($filtros['sucursal_id']) && $filtros['sucursal_id'] !== ''
            ? (int) $filtros['sucursal_id']
            : null;

        $scope = ($this->scope)($actor, $sucursalId, $tipo);
        $periodo = ($this->periodo)($filtros);

        return $this->pagos->detallePagos(
            $scope['sucursalIds'],
            [
                'desde' => $periodo->desde,
                'hasta' => $periodo->hastaDatos,
                'concepto' => (string) ($filtros['concepto'] ?? ''),
                'medio_pago' => (string) ($filtros['medio_pago'] ?? ''),
                'estado' => (string) ($filtros['estado'] ?? 'todos'),
            ],
            $page,
            $perPage,
        );
    }
}
