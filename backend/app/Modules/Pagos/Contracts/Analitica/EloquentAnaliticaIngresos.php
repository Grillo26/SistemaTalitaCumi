<?php

namespace App\Modules\Pagos\Contracts\Analitica;

use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Implementación de los agregados analíticos de Pagos.
 *
 * La atribución por profesional solo usa el profesional del paquete; los
 * pagos de inscripciones, entrevistas y diagnósticos quedan como “sin
 * profesional”. Así un pago nunca se reparte entre varios profesionales.
 */
final class EloquentAnaliticaIngresos implements AnaliticaIngresosContract
{
    /**
     * @param  list<int>  $sucursalIds
     * @param  array<string, mixed>  $filtros
     * @return list<array{
     *     sucursal_id:int,
     *     clave:int,
     *     bruto:string,
     *     anulado:string,
     *     neto:string,
     *     cantidad:int,
     *     cantidad_anulaciones:int
     * }>
     */
    public function ingresosPorDimension(
        array $sucursalIds,
        string $desde,
        string $hasta,
        string $zona,
        string $dimension,
        array $filtros = [],
    ): array {
        if ($sucursalIds === []) {
            return [];
        }

        $dimensionSql = $this->dimensionSql($dimension);
        $gross = $this->brutos($sucursalIds, $desde, $hasta, $dimensionSql, $filtros);
        $annulled = $this->anulados($sucursalIds, $desde, $hasta, $zona, $dimensionSql, $filtros);
        $filas = [];

        foreach ($gross as $fila) {
            $clave = $this->clave($fila->sucursal_id, $fila->clave);
            $filas[$clave] = [
                'sucursal_id' => (int) $fila->sucursal_id,
                'clave' => (int) $fila->clave,
                'bruto' => bcadd((string) $fila->bruto, '0', 2),
                'anulado' => '0.00',
                'neto' => '0.00',
                'cantidad' => (int) $fila->cantidad,
                'cantidad_anulaciones' => 0,
            ];
        }

        foreach ($annulled as $fila) {
            $clave = $this->clave($fila->sucursal_id, $fila->clave);
            $filas[$clave] ??= [
                'sucursal_id' => (int) $fila->sucursal_id,
                'clave' => (int) $fila->clave,
                'bruto' => '0.00',
                'anulado' => '0.00',
                'neto' => '0.00',
                'cantidad' => 0,
                'cantidad_anulaciones' => 0,
            ];

            $filas[$clave]['anulado'] = bcadd((string) $fila->anulado, '0', 2);
            $filas[$clave]['cantidad_anulaciones'] = (int) $fila->cantidad;
        }

        foreach ($filas as &$fila) {
            $fila['neto'] = bcsub($fila['bruto'], $fila['anulado'], 2);
        }
        unset($fila);

        usort($filas, static fn (array $a, array $b): int => [
            $a['sucursal_id'],
            $a['clave'],
        ] <=> [
            $b['sucursal_id'],
            $b['clave'],
        ]);

        return array_values($filas);
    }

    /**
     * @param  list<int>  $sucursalIds
     * @param  array<string, mixed>  $filtros
     * @return Collection<int, object>
     */
    private function brutos(
        array $sucursalIds,
        string $desde,
        string $hasta,
        string $dimensionSql,
        array $filtros,
    ): Collection {
        $query = DB::table('pago as p')
            ->leftJoin('inscripcion_sala as i', 'i.id', '=', 'p.inscripcion_sala_id')
            ->leftJoin('paquete_sesiones as ps', 'ps.id', '=', 'p.paquete_sesiones_id')
            ->leftJoin('atencion_entrevista as ae', 'ae.id', '=', 'p.atencion_entrevista_id')
            ->leftJoin('atencion_diagnostico as ad', 'ad.id', '=', 'p.atencion_diagnostico_id')
            ->whereIn('p.sucursal_id', $sucursalIds)
            ->whereDate('p.fecha_pago', '>=', $desde)
            ->whereDate('p.fecha_pago', '<=', $hasta);

        $this->aplicarFiltros($query, $filtros);

        return $query
            ->selectRaw('p.sucursal_id as sucursal_id')
            ->selectRaw($dimensionSql.' as clave')
            ->selectRaw('COUNT(*) as cantidad')
            ->selectRaw('COALESCE(SUM(p.monto), 0) as bruto')
            ->groupByRaw($this->groupBySql($dimensionSql))
            ->get();
    }

    /**
     * @param  list<int>  $sucursalIds
     * @param  array<string, mixed>  $filtros
     * @return Collection<int, object>
     */
    private function anulados(
        array $sucursalIds,
        string $desde,
        string $hasta,
        string $zona,
        string $dimensionSql,
        array $filtros,
    ): Collection {
        $inicio = CarbonImmutable::parse($desde, $zona)->startOfDay()->utc();
        $fin = CarbonImmutable::parse($hasta, $zona)->addDay()->startOfDay()->utc();

        $query = DB::table('pago_anulacion as pa')
            ->join('pago as p', 'p.id', '=', 'pa.pago_id')
            ->leftJoin('inscripcion_sala as i', 'i.id', '=', 'p.inscripcion_sala_id')
            ->leftJoin('paquete_sesiones as ps', 'ps.id', '=', 'p.paquete_sesiones_id')
            ->leftJoin('atencion_entrevista as ae', 'ae.id', '=', 'p.atencion_entrevista_id')
            ->leftJoin('atencion_diagnostico as ad', 'ad.id', '=', 'p.atencion_diagnostico_id')
            ->whereIn('p.sucursal_id', $sucursalIds)
            ->where('pa.anulado_en', '>=', $inicio)
            ->where('pa.anulado_en', '<', $fin);

        $this->aplicarFiltros($query, $filtros);

        $anulaciones = $query
            ->selectRaw('p.sucursal_id as sucursal_id')
            ->selectRaw($dimensionSql.' as clave')
            ->selectRaw('COUNT(*) as cantidad')
            ->selectRaw('COALESCE(SUM(p.monto), 0) as anulado')
            ->groupByRaw($this->groupBySql($dimensionSql))
            ->get();

        $legacyQuery = DB::table('pago as p')
            ->leftJoin('pago_anulacion as pa', 'pa.pago_id', '=', 'p.id')
            ->leftJoin('inscripcion_sala as i', 'i.id', '=', 'p.inscripcion_sala_id')
            ->leftJoin('paquete_sesiones as ps', 'ps.id', '=', 'p.paquete_sesiones_id')
            ->leftJoin('atencion_entrevista as ae', 'ae.id', '=', 'p.atencion_entrevista_id')
            ->leftJoin('atencion_diagnostico as ad', 'ad.id', '=', 'p.atencion_diagnostico_id')
            ->whereIn('p.sucursal_id', $sucursalIds)
            ->where('p.estado', 'anulado')
            ->whereNull('pa.id')
            ->where('p.anulado_en', '>=', $inicio)
            ->where('p.anulado_en', '<', $fin);

        $this->aplicarFiltros($legacyQuery, $filtros);

        $legacy = $legacyQuery
            ->selectRaw('p.sucursal_id as sucursal_id')
            ->selectRaw($dimensionSql.' as clave')
            ->selectRaw('COUNT(*) as cantidad')
            ->selectRaw('COALESCE(SUM(p.monto), 0) as anulado')
            ->groupByRaw($this->groupBySql($dimensionSql))
            ->get();

        return $anulaciones->concat($legacy);
    }

    /**
     * @param  array<string, mixed>  $filtros
     */
    private function aplicarFiltros(Builder $query, array $filtros): void
    {
        if (! empty($filtros['servicio_id'])) {
            $query->whereRaw(
                'COALESCE(i.servicio_id, ps.servicio_id, ae.servicio_id, ad.servicio_id, 0) = ?',
                [(int) $filtros['servicio_id']],
            );
        }

        if (! empty($filtros['profesional_id'])) {
            $query->whereRaw('COALESCE(ps.profesional_id, 0) = ?', [(int) $filtros['profesional_id']]);
        }
    }

    private function dimensionSql(string $dimension): string
    {
        return match ($dimension) {
            'profesional' => 'COALESCE(ps.profesional_id, 0)',
            'sucursal' => 'p.sucursal_id',
            default => 'COALESCE(i.servicio_id, ps.servicio_id, ae.servicio_id, ad.servicio_id, 0)',
        };
    }

    private function groupBySql(string $dimensionSql): string
    {
        return $dimensionSql === 'p.sucursal_id'
            ? 'p.sucursal_id'
            : 'p.sucursal_id, '.$dimensionSql;
    }

    private function clave(int|string $sucursalId, int|string $clave): string
    {
        return (int) $sucursalId.':'.(int) $clave;
    }
}
