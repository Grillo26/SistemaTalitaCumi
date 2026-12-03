<?php

namespace App\Modules\Pagos\Contracts\Anulaciones;

/**
 * Contrato de lectura para 9.1 — Reportes de ingresos
 * (docs/09_REPORTES_ALERTAS/1_ingresos_diarios_semanales.md).
 *
 * 9.1 debe descontar las anulaciones del período. Las fechas son locales
 * (`Y-m-d`); la implementación las convierte a UTC con `zona_horaria`.
 */
interface AnulacionesReporteContract
{
    public function totalAnulado(int $sucursalId, string $desde, string $hasta): string;

    /**
     * @return list<array{medio_pago: string, cantidad: int, monto: string}>
     */
    public function anulacionesPorMedio(int $sucursalId, string $desde, string $hasta): array;

    /**
     * @return list<array{motivo_codigo: string, motivo_nombre: string, cantidad: int, monto: string}>
     */
    public function anulacionesPorMotivo(int $sucursalId, string $desde, string $hasta): array;
}
