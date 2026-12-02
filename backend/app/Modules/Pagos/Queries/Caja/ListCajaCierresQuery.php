<?php

namespace App\Modules\Pagos\Queries\Caja;

use App\Models\User;
use App\Modules\Organizacion\Contracts\UserBranchAccessContract;
use App\Modules\Pagos\Models\CajaCierre;
use App\Modules\Pagos\Support\Caja\CajaPresenter;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

/**
 * [08.03/RF-012, FP-04, CA-009]
 *
 * Listado de cierres por sucursal, período y estado (vigente/reemplazado).
 * Fuera de alcance devuelve listado vacío; nunca revela otra sucursal.
 */
final class ListCajaCierresQuery
{
    public const SORT_PERMITIDOS = ['fecha', 'version', 'diferencia', 'cerrado_en', 'created_at'];

    public function __construct(private readonly UserBranchAccessContract $access) {}

    /**
     * @param  array<string, mixed>  $filtros
     */
    public function __invoke(
        array $filtros,
        User $actor,
        int $page = 1,
        int $perPage = 20,
        string $sort = 'fecha',
        string $direction = 'desc',
    ): LengthAwarePaginator {
        $perPage = max(1, min($perPage, 50));
        $accesibles = $this->access->accesibles($actor->id);
        $sucursal = isset($filtros['sucursal_id']) && $filtros['sucursal_id'] !== ''
            ? (int) $filtros['sucursal_id']
            : null;

        $query = CajaCierre::query()
            ->with(['sucursal:id,codigo,nombre', 'entregas', 'reemplazadoPor:id,reemplaza_a_id']);

        if ($accesibles === [] || ($sucursal !== null && ! in_array($sucursal, $accesibles, true))) {
            $query->whereRaw('1 = 0');
        } elseif ($sucursal !== null) {
            $query->where('caja_cierre.sucursal_id', $sucursal);
        } else {
            $query->porSucursales($accesibles);
        }

        if (! empty($filtros['periodo_desde'])) {
            $query->whereDate('caja_cierre.fecha', '>=', (string) $filtros['periodo_desde']);
        }

        if (! empty($filtros['periodo_hasta'])) {
            $query->whereDate('caja_cierre.fecha', '<=', (string) $filtros['periodo_hasta']);
        }

        $this->filtrarEstado($query, (string) ($filtros['estado'] ?? ''));

        $sort = in_array($sort, self::SORT_PERMITIDOS, true) ? $sort : 'fecha';
        $direction = $direction === 'asc' ? 'asc' : 'desc';

        return $query
            ->orderBy('caja_cierre.'.$sort, $direction)
            ->orderBy('caja_cierre.id', $direction)
            ->paginate($perPage, ['caja_cierre.*'], 'page', max(1, $page))
            ->withQueryString();
    }

    private function filtrarEstado(Builder $query, string $estado): void
    {
        if ($estado === 'vigente') {
            $query->whereNotExists(function ($sub): void {
                $sub->selectRaw('1')
                    ->from('caja_cierre as reemplazo')
                    ->whereColumn('reemplazo.reemplaza_a_id', 'caja_cierre.id');
            });

            return;
        }

        if ($estado === 'reemplazado') {
            $query->whereExists(function ($sub): void {
                $sub->selectRaw('1')
                    ->from('caja_cierre as reemplazo')
                    ->whereColumn('reemplazo.reemplaza_a_id', 'caja_cierre.id');
            });
        }
    }

    /**
     * @param  iterable<int, CajaCierre>  $cierres
     * @return list<array<string, mixed>>
     */
    public static function presentar(iterable $cierres): array
    {
        $filas = [];

        foreach ($cierres as $cierre) {
            $fila = CajaPresenter::cierre($cierre);
            $fila['sucursal_codigo'] = $cierre->sucursal?->codigo;
            $fila['sucursal_nombre'] = $cierre->sucursal?->nombre;
            $filas[] = $fila;
        }

        return $filas;
    }
}
