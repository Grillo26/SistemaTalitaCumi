<?php

namespace App\Modules\Pagos\Support\PlanCuotas;

use App\Modules\Pagos\Models\Cuota;
use App\Modules\Pagos\Models\PlanCuota;
use Illuminate\Database\Eloquent\Builder;

/**
 * Exportación CSV del listado de planes (08.05/RF-013, RNF-010).
 *
 * BOM UTF-8, separador `;`, escape de fórmulas, lazy y sin nombres de
 * pacientes: usa el código. El PDF queda pendiente.
 */
final class PlanCuotasCsvExporter
{
    public const DELIMITER = ';';

    public function __construct(private readonly PlanCuotasSettings $settings) {}

    public function count(Builder $query): int
    {
        return (clone $query)->reorder()->count('plan_cuotas.id');
    }

    /**
     * @param  resource  $handle
     */
    public function write(Builder $query, mixed $handle): void
    {
        $hoy = $this->settings->hoy();

        fwrite($handle, "\xEF\xBB\xBF");
        fputcsv($handle, [
            'ID',
            'Entidad',
            'Sucursal',
            'Paciente (código)',
            'Monto total',
            'Pagado',
            'Anulado',
            'Saldo pendiente',
            'Estado',
            'Cuotas',
            'Próximo vencimiento',
        ], self::DELIMITER, '"', '');

        foreach ($query->lazy(200) as $plan) {
            /** @var PlanCuota $plan */
            $cuotas = $plan->relationLoaded('cuotas') ? $plan->cuotas : collect();
            $proximo = $cuotas
                ->filter(static fn (Cuota $cuota): bool => $cuota->estado->value !== 'anulada'
                    && $cuota->estado->value !== 'pagada')
                ->sortBy('fecha_vencimiento')
                ->first();

            fputcsv($handle, [
                (int) $plan->id,
                $this->seguro($plan->entidad_referencia_snapshot),
                $this->seguro($plan->sucursal_nombre_snapshot),
                $this->seguro($plan->paciente_codigo_snapshot ?? '—'),
                (string) $plan->monto_total,
                (string) $plan->monto_pagado,
                (string) $plan->monto_anulado,
                (string) $plan->saldo_pendiente,
                $plan->estado->label(),
                $cuotas->count(),
                $proximo?->fecha_vencimiento->toDateString() ?? '',
            ], self::DELIMITER, '"', '');
        }
    }

    private function seguro(?string $valor): string
    {
        $valor = (string) $valor;

        return preg_match('/^[=+\-@]/', $valor) === 1 ? "'".$valor : $valor;
    }
}
