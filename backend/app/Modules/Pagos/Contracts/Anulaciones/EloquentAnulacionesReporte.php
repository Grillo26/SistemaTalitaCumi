<?php

namespace App\Modules\Pagos\Contracts\Anulaciones;

use App\Modules\Pagos\Models\PagoAnulacion;
use App\Modules\Pagos\Support\Anulaciones\AnulacionSettings;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Implementación real del contrato de reportes de anulaciones para 9.1.
 *
 * Solo lectura. No modifica 9.1 ni escribe en tablas de otros módulos.
 */
final class EloquentAnulacionesReporte implements AnulacionesReporteContract
{
    public function __construct(private readonly AnulacionSettings $settings) {}

    public function totalAnulado(int $sucursalId, string $desde, string $hasta): string
    {
        $valor = $this->base($sucursalId, $desde, $hasta)->sum('pago.monto');

        return bcadd((string) ($valor ?? '0'), '0', 2);
    }

    public function anulacionesPorMedio(int $sucursalId, string $desde, string $hasta): array
    {
        return $this->base($sucursalId, $desde, $hasta)
            ->select([
                'pago.medio_pago',
                DB::raw('COUNT(*) as cantidad'),
                DB::raw('COALESCE(SUM(pago.monto), 0) as monto'),
            ])
            ->groupBy('pago.medio_pago')
            ->orderBy('pago.medio_pago')
            ->get()
            ->map(static fn ($fila): array => [
                'medio_pago' => (string) $fila->medio_pago,
                'cantidad' => (int) $fila->cantidad,
                'monto' => bcadd((string) $fila->monto, '0', 2),
            ])
            ->values()
            ->all();
    }

    public function anulacionesPorMotivo(int $sucursalId, string $desde, string $hasta): array
    {
        return $this->base($sucursalId, $desde, $hasta)
            ->select([
                'pago_anulacion.motivo_codigo_snapshot',
                'pago_anulacion.motivo_nombre_snapshot',
                DB::raw('COUNT(*) as cantidad'),
                DB::raw('COALESCE(SUM(pago.monto), 0) as monto'),
            ])
            ->groupBy([
                'pago_anulacion.motivo_codigo_snapshot',
                'pago_anulacion.motivo_nombre_snapshot',
            ])
            ->orderByDesc('cantidad')
            ->get()
            ->map(static fn ($fila): array => [
                'motivo_codigo' => (string) $fila->motivo_codigo_snapshot,
                'motivo_nombre' => (string) $fila->motivo_nombre_snapshot,
                'cantidad' => (int) $fila->cantidad,
                'monto' => bcadd((string) $fila->monto, '0', 2),
            ])
            ->values()
            ->all();
    }

    private function base(int $sucursalId, string $desde, string $hasta): Builder
    {
        $zona = $this->settings->zona();
        $inicio = CarbonImmutable::parse($desde, $zona)->startOfDay()->utc();
        $fin = CarbonImmutable::parse($hasta, $zona)->addDay()->startOfDay()->utc();

        return PagoAnulacion::query()
            ->join('pago', 'pago.id', '=', 'pago_anulacion.pago_id')
            ->where('pago_anulacion.sucursal_id', $sucursalId)
            ->where('pago_anulacion.anulado_en', '>=', $inicio)
            ->where('pago_anulacion.anulado_en', '<', $fin);
    }
}
