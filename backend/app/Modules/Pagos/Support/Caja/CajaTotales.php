<?php

namespace App\Modules\Pagos\Support\Caja;

/**
 * Totales calculados de una caja, sin doble descuento (08.03/RF-003,
 * RF-004, RF-006, RF-007, RN-003, RN-005; 08.04/RF-005, RF-006, RN-005).
 *
 * `bruto` incluye todos los pagos del día, incluso los luego anulados.
 * `anulado` suma las anulaciones imputadas a este día (misma fecha o ajuste
 * desde un día cerrado). `neto = bruto - anulado`.
 * El saldo esperado en efectivo usa el bruto y resta la anulación una sola vez.
 */
final readonly class CajaTotales
{
    /**
     * @param  array<string, array{cantidad: int, bruto: string, anulado: string, neto: string}>  $porMedio
     */
    public function __construct(
        public string $efectivoBruto,
        public string $efectivoAnulado,
        public string $efectivoNeto,
        public string $qrBruto,
        public string $qrAnulado,
        public string $qrNeto,
        public string $gastosTotal,
        public string $esperadoEfectivo,
        public int $pagosCantidad,
        public int $pagosAnulados,
        public array $porMedio,
        public string $efectivoAjustes = '0.00',
        public string $qrAjustes = '0.00',
        public string $anulacionesTotal = '0.00',
        public string $ajustesTotal = '0.00',
        public int $anulacionesCantidad = 0,
        public int $ajustesCantidad = 0,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'efectivo_bruto' => $this->efectivoBruto,
            'efectivo_anulado' => $this->efectivoAnulado,
            'efectivo_neto' => $this->efectivoNeto,
            'qr_bruto' => $this->qrBruto,
            'qr_anulado' => $this->qrAnulado,
            'qr_neto' => $this->qrNeto,
            'gastos_total' => $this->gastosTotal,
            'esperado_efectivo' => $this->esperadoEfectivo,
            'pagos_cantidad' => $this->pagosCantidad,
            'pagos_anulados' => $this->pagosAnulados,
            'por_medio' => $this->porMedio,
            'efectivo_ajustes' => $this->efectivoAjustes,
            'qr_ajustes' => $this->qrAjustes,
            'anulaciones_total' => $this->anulacionesTotal,
            'ajustes_total' => $this->ajustesTotal,
            'anulaciones_cantidad' => $this->anulacionesCantidad,
            'ajustes_cantidad' => $this->ajustesCantidad,
        ];
    }
}
