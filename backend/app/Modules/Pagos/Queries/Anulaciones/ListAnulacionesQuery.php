<?php

namespace App\Modules\Pagos\Queries\Anulaciones;

use App\Models\User;
use App\Modules\Organizacion\Contracts\UserBranchAccessContract;
use App\Modules\Pagos\Models\PagoAnulacion;
use App\Modules\Pagos\Support\Anulaciones\AnulacionSettings;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * [08.04/RF-012, RF-014, RN-010, CU-03, CA-009, CA-010]
 *
 * Listado y resumen de anulaciones. El período se filtra por fecha de
 * anulación en `zona_horaria` (UTC en BD). El alcance por sucursal es
 * fail-closed: una sucursal fuera de alcance devuelve listado vacío.
 */
final class ListAnulacionesQuery
{
    public const SORT_PERMITIDOS = ['anulado_en', 'fecha_imputacion'];

    public function __construct(
        private readonly UserBranchAccessContract $access,
        private readonly AnulacionSettings $settings,
    ) {}

    /**
     * @param  array<string, mixed>  $filtros
     * @return array{paginador: LengthAwarePaginator, resumen: array<string, mixed>}
     */
    public function __invoke(
        array $filtros,
        User $actor,
        int $page = 1,
        int $perPage = 20,
        string $sort = 'anulado_en',
        string $direction = 'desc',
    ): array {
        $perPage = max(1, min($perPage, 50));

        $paginador = $this->builder($filtros, $actor, $sort, $direction)
            ->paginate(
                $perPage,
                ['pago_anulacion.*'],
                'page',
                max(1, $page),
            )
            ->withQueryString();

        return [
            'paginador' => $paginador,
            'resumen' => $this->resumen($filtros, $actor),
        ];
    }

    /**
     * @param  array<string, mixed>  $filtros
     */
    public function builder(
        array $filtros,
        User $actor,
        string $sort = 'anulado_en',
        string $direction = 'desc',
    ): Builder {
        $query = PagoAnulacion::query()
            ->with(['pago', 'comprobanteAnulacion']);

        $accesibles = $this->access->accesibles($actor->id);
        $sucursal = isset($filtros['sucursal_id']) && $filtros['sucursal_id'] !== ''
            ? (int) $filtros['sucursal_id']
            : null;

        if ($accesibles === [] || ($sucursal !== null && ! in_array($sucursal, $accesibles, true))) {
            $query->whereRaw('1 = 0');
        } elseif ($sucursal !== null) {
            $query->where('pago_anulacion.sucursal_id', $sucursal);
        } else {
            $query->whereIn('pago_anulacion.sucursal_id', $accesibles);
        }

        $zona = $this->settings->zona();

        if (! empty($filtros['periodo_desde'])) {
            $desde = CarbonImmutable::parse((string) $filtros['periodo_desde'], $zona)
                ->startOfDay()
                ->utc();
            $query->where('pago_anulacion.anulado_en', '>=', $desde);
        }

        if (! empty($filtros['periodo_hasta'])) {
            $hasta = CarbonImmutable::parse((string) $filtros['periodo_hasta'], $zona)
                ->addDay()
                ->startOfDay()
                ->utc();
            $query->where('pago_anulacion.anulado_en', '<', $hasta);
        }

        if (! empty($filtros['paciente_id'])) {
            $query->where('pago_anulacion.paciente_id', (int) $filtros['paciente_id']);
        }

        if (! empty($filtros['paciente'])) {
            $paciente = trim((string) $filtros['paciente']);
            $query->whereHas('pago', static function (Builder $consulta) use ($paciente): void {
                $consulta->where('pago.paciente_nombre_snapshot', 'like', '%'.$paciente.'%');
            });
        }

        if (! empty($filtros['motivo_id'])) {
            $query->where('pago_anulacion.motivo_id', (int) $filtros['motivo_id']);
        }

        $sort = in_array($sort, self::SORT_PERMITIDOS, true) ? $sort : 'anulado_en';
        $direction = $direction === 'asc' ? 'asc' : 'desc';

        return $query
            ->orderBy('pago_anulacion.'.$sort, $direction)
            ->orderBy('pago_anulacion.id', $direction);
    }

    /**
     * @param  array<string, mixed>  $filtros
     * @return array<string, mixed>
     */
    private function resumen(array $filtros, User $actor): array
    {
        $base = $this->builder($filtros, $actor)
            ->join('pago', 'pago.id', '=', 'pago_anulacion.pago_id');

        $cantidad = (clone $base)->reorder()->count('pago_anulacion.id');
        $montoTotal = $this->decimal((clone $base)->reorder()->sum('pago.monto'));
        $ajustesCantidad = (clone $base)
            ->reorder()
            ->where('pago_anulacion.es_ajuste', true)
            ->count('pago_anulacion.id');
        $ajustesTotal = $this->decimal(
            (clone $base)
                ->reorder()
                ->where('pago_anulacion.es_ajuste', true)
                ->sum('pago.monto'),
        );

        $porMotivo = (clone $base)
            ->reorder()
            ->select([
                'pago_anulacion.motivo_id',
                'pago_anulacion.motivo_codigo_snapshot',
                'pago_anulacion.motivo_nombre_snapshot',
                DB::raw('COUNT(*) as cantidad'),
                DB::raw('COALESCE(SUM(pago.monto), 0) as monto'),
            ])
            ->groupBy([
                'pago_anulacion.motivo_id',
                'pago_anulacion.motivo_codigo_snapshot',
                'pago_anulacion.motivo_nombre_snapshot',
            ])
            ->orderByDesc('cantidad')
            ->get()
            ->map(static fn ($fila): array => [
                'motivo_id' => (int) $fila->motivo_id,
                'motivo_codigo' => (string) $fila->motivo_codigo_snapshot,
                'motivo_nombre' => (string) $fila->motivo_nombre_snapshot,
                'cantidad' => (int) $fila->cantidad,
                'monto' => bcadd((string) $fila->monto, '0', 2),
            ])
            ->values()
            ->all();

        return [
            'cantidad' => $cantidad,
            'monto_total' => $montoTotal,
            'ajustes_cantidad' => $ajustesCantidad,
            'ajustes_total' => $ajustesTotal,
            'por_motivo' => $porMotivo,
        ];
    }

    private function decimal(mixed $valor): string
    {
        return bcadd((string) ($valor ?? '0'), '0', 2);
    }
}
