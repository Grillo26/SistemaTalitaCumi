<?php

namespace App\Modules\Pagos\Queries\Caja;

use App\Modules\Pagos\Enums\EstadoGastoCaja;
use App\Modules\Pagos\Enums\EstadoPago;
use App\Modules\Pagos\Models\CajaGasto;
use App\Modules\Pagos\Models\MedioPago;
use App\Modules\Pagos\Models\Pago;
use App\Modules\Pagos\Models\PagoAnulacion;
use App\Modules\Pagos\Support\Caja\CajaTotales;
use Illuminate\Support\Collection;

/**
 * Agregación de caja calculada por consulta (08.03/RF-003, RF-004, RF-006,
 * RN-003, RN-005; 08.04/RF-005, RF-006, RN-005).
 *
 * El bruto se atribuye por `pago.fecha_pago`. Las anulaciones se atribuyen por
 * `pago_anulacion.fecha_imputacion`: la misma fecha del pago o el día actual
 * cuando la caja original está cerrada. Las anulaciones históricas sin
 * `pago_anulacion` (datos previos a 08.04) siguen contando por fecha de pago.
 */
final class CajaTotalesQuery
{
    public function __invoke(
        int $sucursalId,
        string $fecha,
        string $montoInicial,
        ?int $cajaId = null,
    ): CajaTotales {
        $pagos = $this->pagos($sucursalId, $fecha);
        $gastos = $cajaId === null ? '0.00' : $this->gastosTotal($cajaId);
        $anulaciones = $this->anulaciones($sucursalId, $fecha);

        return $this->calcular($pagos, $montoInicial, $gastos, $anulaciones);
    }

    /**
     * @return Collection<int, Pago>
     */
    public function pagos(int $sucursalId, string $fecha): Collection
    {
        return Pago::query()
            ->leftJoin('pago_anulacion', 'pago_anulacion.pago_id', '=', 'pago.id')
            ->where('pago.sucursal_id', $sucursalId)
            ->whereDate('pago.fecha_pago', $fecha)
            ->orderBy('pago.fecha_pago')
            ->orderBy('pago.id')
            ->get([
                'pago.id',
                'pago.numero_correlativo',
                'pago.sucursal_id',
                'pago.sucursal_codigo_snapshot',
                'pago.fecha_pago',
                'pago.monto',
                'pago.medio_pago',
                'pago.referencia_pago',
                'pago.estado',
                'pago.anulado_en',
                'pago.motivo_anulacion',
                'pago.usuario_registro_id',
                'pago.created_at',
                'pago_anulacion.id as anulacion_id',
                'pago_anulacion.fecha_imputacion as anulacion_fecha_imputacion',
                'pago_anulacion.es_ajuste as anulacion_es_ajuste',
            ]);
    }

    /**
     * Anulaciones imputadas a esta caja, incluidas las de pagos de otros días.
     *
     * @return Collection<int, PagoAnulacion>
     */
    public function anulaciones(int $sucursalId, string $fecha): Collection
    {
        return PagoAnulacion::query()
            ->where('pago_anulacion.sucursal_id', $sucursalId)
            ->whereDate('pago_anulacion.fecha_imputacion', $fecha)
            ->with(['pago', 'motivo'])
            ->orderBy('pago_anulacion.anulado_en')
            ->orderBy('pago_anulacion.id')
            ->get();
    }

    /**
     * @return Collection<int, CajaGasto>
     */
    public function gastos(int $cajaId): Collection
    {
        return CajaGasto::query()
            ->where('caja_gasto.caja_id', $cajaId)
            ->orderBy('caja_gasto.created_at')
            ->orderBy('caja_gasto.id')
            ->get();
    }

    public function gastosTotal(int $cajaId): string
    {
        $total = '0.00';

        $montos = CajaGasto::query()
            ->where('caja_gasto.caja_id', $cajaId)
            ->where('caja_gasto.estado', EstadoGastoCaja::VIGENTE->value)
            ->pluck('monto');

        foreach ($montos as $monto) {
            $total = bcadd($total, (string) $monto, 2);
        }

        return $total;
    }

    /**
     * @param  Collection<int, Pago>  $pagos
     * @param  Collection<int, PagoAnulacion>|null  $anulaciones
     */
    public function calcular(
        Collection $pagos,
        string $montoInicial,
        string $gastos,
        ?Collection $anulaciones = null,
    ): CajaTotales {
        $anulaciones ??= collect();
        $porMedio = [];

        foreach (MedioPago::query()->orderBy('orden')->orderBy('id')->pluck('codigo') as $codigo) {
            $porMedio[$codigo] = ['cantidad' => 0, 'bruto' => '0.00', 'anulado' => '0.00', 'neto' => '0.00'];
        }

        foreach ($pagos as $pago) {
            $codigo = (string) $pago->medio_pago;
            $porMedio[$codigo] ??= ['cantidad' => 0, 'bruto' => '0.00', 'anulado' => '0.00', 'neto' => '0.00'];
            $porMedio[$codigo]['cantidad']++;
            $porMedio[$codigo]['bruto'] = bcadd($porMedio[$codigo]['bruto'], (string) $pago->monto, 2);
        }

        $anulacionesTotal = '0.00';
        $ajustesTotal = '0.00';
        $anulacionesCantidad = 0;
        $ajustesCantidad = 0;

        foreach ($anulaciones as $anulacion) {
            $pago = $anulacion->pago;

            if ($pago === null) {
                continue;
            }

            $codigo = (string) $pago->medio_pago;
            $monto = (string) $pago->monto;
            $porMedio[$codigo] ??= ['cantidad' => 0, 'bruto' => '0.00', 'anulado' => '0.00', 'neto' => '0.00'];
            $porMedio[$codigo]['anulado'] = bcadd($porMedio[$codigo]['anulado'], $monto, 2);
            $anulacionesTotal = bcadd($anulacionesTotal, $monto, 2);
            $anulacionesCantidad++;

            if ($anulacion->es_ajuste) {
                $ajustesTotal = bcadd($ajustesTotal, $monto, 2);
                $ajustesCantidad++;
            }
        }

        // Compatibilidad con anulaciones anteriores a 08.04 (sin pago_anulacion).
        foreach ($pagos as $pago) {
            if ($pago->estado !== EstadoPago::ANULADO || $pago->getAttribute('anulacion_id') !== null) {
                continue;
            }

            $codigo = (string) $pago->medio_pago;
            $monto = (string) $pago->monto;
            $porMedio[$codigo] ??= ['cantidad' => 0, 'bruto' => '0.00', 'anulado' => '0.00', 'neto' => '0.00'];
            $porMedio[$codigo]['anulado'] = bcadd($porMedio[$codigo]['anulado'], $monto, 2);
            $anulacionesTotal = bcadd($anulacionesTotal, $monto, 2);
            $anulacionesCantidad++;
        }

        foreach ($porMedio as $codigo => $valores) {
            $porMedio[$codigo]['neto'] = bcsub($valores['bruto'], $valores['anulado'], 2);
        }

        $efectivoBruto = $porMedio['efectivo']['bruto'] ?? '0.00';
        $efectivoAnulado = $porMedio['efectivo']['anulado'] ?? '0.00';
        $efectivoNeto = bcsub($efectivoBruto, $efectivoAnulado, 2);
        $qrBruto = $porMedio['qr']['bruto'] ?? '0.00';
        $qrAnulado = $porMedio['qr']['anulado'] ?? '0.00';
        $qrNeto = bcsub($qrBruto, $qrAnulado, 2);
        $efectivoAjustes = $this->sumarAjustes($anulaciones, 'efectivo');
        $qrAjustes = $this->sumarAjustes($anulaciones, 'qr');

        // Fórmula de RN-005 sin doble descuento: inicial + bruto - gastos - anulado.
        $esperado = bcadd($montoInicial, $efectivoBruto, 2);
        $esperado = bcsub($esperado, $gastos, 2);
        $esperado = bcsub($esperado, $efectivoAnulado, 2);

        return new CajaTotales(
            efectivoBruto: $efectivoBruto,
            efectivoAnulado: $efectivoAnulado,
            efectivoNeto: $efectivoNeto,
            qrBruto: $qrBruto,
            qrAnulado: $qrAnulado,
            qrNeto: $qrNeto,
            gastosTotal: $gastos,
            esperadoEfectivo: $esperado,
            pagosCantidad: $pagos->count(),
            pagosAnulados: $pagos->filter(static fn (Pago $pago): bool => $pago->estado === EstadoPago::ANULADO)->count(),
            porMedio: $porMedio,
            efectivoAjustes: $efectivoAjustes,
            qrAjustes: $qrAjustes,
            anulacionesTotal: $anulacionesTotal,
            ajustesTotal: $ajustesTotal,
            anulacionesCantidad: $anulacionesCantidad,
            ajustesCantidad: $ajustesCantidad,
        );
    }

    /**
     * @param  Collection<int, PagoAnulacion>  $anulaciones
     */
    private function sumarAjustes(Collection $anulaciones, string $medio): string
    {
        $total = '0.00';

        foreach ($anulaciones as $anulacion) {
            if (! $anulacion->es_ajuste || $anulacion->pago === null) {
                continue;
            }

            if ((string) $anulacion->pago->medio_pago !== $medio) {
                continue;
            }

            $total = bcadd($total, (string) $anulacion->pago->monto, 2);
        }

        return $total;
    }
}
