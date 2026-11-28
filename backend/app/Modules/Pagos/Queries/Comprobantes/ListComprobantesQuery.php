<?php

namespace App\Modules\Pagos\Queries\Comprobantes;

use App\Models\User;
use App\Modules\Organizacion\Contracts\ParameterReaderContract;
use App\Modules\Organizacion\Contracts\UserBranchAccessContract;
use App\Modules\Organizacion\Exceptions\ParameterNotFoundException;
use App\Modules\Pagos\Models\Comprobante;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

/**
 * Listado de comprobantes por período, sucursal, paciente, tipo y estado
 * (08.02/RF-008, FP-03). Solo Administración/Superadmin.
 */
final class ListComprobantesQuery
{
    public const SORT = ['fecha_emision', 'numero_visible', 'tipo'];

    public function __construct(
        private readonly UserBranchAccessContract $access,
        private readonly ParameterReaderContract $parameters,
    ) {}

    /**
     * @param  array<string, mixed>  $filtros
     */
    public function __invoke(
        array $filtros,
        User $actor,
        int $page = 1,
        int $perPage = 20,
        string $sort = 'fecha_emision',
        string $direction = 'desc',
    ): LengthAwarePaginator {
        $perPage = max(1, min($perPage, 50));

        return $this->builder($filtros, $actor, $sort, $direction)
            ->paginate($perPage, ['*'], 'page', max(1, $page))
            ->withQueryString();
    }

    /**
     * @param  array<string, mixed>  $filtros
     */
    public function builder(array $filtros, User $actor, string $sort = 'fecha_emision', string $direction = 'desc'): Builder
    {
        $query = Comprobante::query()->with(['pago', 'entregas']);

        $accesibles = $this->access->accesibles($actor->id);
        $sucursal = isset($filtros['sucursal_id']) && $filtros['sucursal_id'] !== ''
            ? (int) $filtros['sucursal_id']
            : null;

        if ($accesibles === [] || ($sucursal !== null && ! in_array($sucursal, $accesibles, true))) {
            $query->whereRaw('1 = 0');
        } elseif ($sucursal !== null) {
            $query->where('comprobante.sucursal_id', $sucursal);
        } else {
            $query->porSucursales($accesibles);
        }

        $zona = $this->zonaHoraria();
        $this->fechas($query, $filtros, $zona);

        if (! empty($filtros['paciente_id'])) {
            $query->where('comprobante.paciente_id', (int) $filtros['paciente_id']);
        }

        if (! empty($filtros['tipo'])) {
            $query->where('comprobante.tipo', (string) $filtros['tipo']);
        }

        if (! empty($filtros['estado'])) {
            $estado = (string) $filtros['estado'];
            $query->whereHas('pago', static fn (Builder $pago) => $pago->where('estado', $estado));
        }

        $sort = in_array($sort, self::SORT, true) ? $sort : 'fecha_emision';
        $direction = $direction === 'asc' ? 'asc' : 'desc';

        return $query
            ->orderBy('comprobante.'.$sort, $direction)
            ->orderBy('comprobante.id', $direction);
    }

    /**
     * @param  array<string, mixed>  $filtros
     */
    private function fechas(Builder $query, array $filtros, string $zona): void
    {
        $desde = ! empty($filtros['periodo_desde']) ? (string) $filtros['periodo_desde'] : null;
        $hasta = ! empty($filtros['periodo_hasta']) ? (string) $filtros['periodo_hasta'] : null;

        if ($desde !== null) {
            $query->where(
                'comprobante.fecha_emision',
                '>=',
                CarbonImmutable::parse($desde, $zona)->startOfDay()->utc(),
            );
        }

        if ($hasta !== null) {
            $query->where(
                'comprobante.fecha_emision',
                '<',
                CarbonImmutable::parse($hasta, $zona)->addDay()->startOfDay()->utc(),
            );
        }
    }

    private function zonaHoraria(): string
    {
        try {
            return (string) $this->parameters->obtener('zona_horaria')->valor;
        } catch (ParameterNotFoundException) {
            return 'America/La_Paz';
        }
    }
}
