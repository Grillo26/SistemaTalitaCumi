<?php

namespace App\Modules\Pagos\Support\Anulaciones;

use App\Modules\Pagos\Models\PagoAnulacion;
use App\Modules\Pagos\Support\Comprobantes\ComprobanteDateFormatter;
use App\Modules\Pagos\Support\PagoSnapshot;
use Illuminate\Database\Eloquent\Builder;

/**
 * Exportación CSV compatible con Excel del reporte de anulaciones
 * (08.04/RF-013, RNF-010). BOM UTF-8, separador `;`, escape de fórmulas,
 * lazy y sin nombres de pacientes: usa el código.
 */
final class AnulacionCsvExporter
{
    public const DELIMITER = ';';

    public function __construct(private readonly AnulacionSettings $settings) {}

    public function count(Builder $query): int
    {
        return (clone $query)->reorder()->count('pago_anulacion.id');
    }

    /**
     * @param  resource  $handle
     */
    public function write(Builder $query, mixed $handle): void
    {
        $zona = $this->settings->zona();

        fwrite($handle, "\xEF\xBB\xBF");
        fputcsv($handle, [
            'ID',
            'Número de pago',
            'Fecha de pago',
            'Sucursal',
            'Paciente (código)',
            'Monto',
            'Medio',
            'Motivo código',
            'Motivo',
            'Usuario',
            'Fecha de anulación',
            'Fecha de imputación',
            'Ajuste por anulación',
            'Caja de imputación',
        ], self::DELIMITER, '"', '');

        foreach ($query->lazy(200) as $anulacion) {
            /** @var PagoAnulacion $anulacion */
            $pago = $anulacion->pago;

            fputcsv($handle, [
                (int) $anulacion->id,
                $pago === null ? '—' : $this->seguro(PagoSnapshot::numeroComprobante($pago)),
                $pago === null ? '—' : ComprobanteDateFormatter::fecha($pago->fecha_pago->toDateString(), $zona),
                $pago === null ? '—' : $this->seguro($pago->sucursal_nombre_snapshot),
                $this->seguro($anulacion->paciente_codigo_snapshot ?? '—'),
                $pago === null ? '0.00' : (string) $pago->monto,
                $pago === null ? '—' : $this->seguro($pago->medio_pago),
                $this->seguro($anulacion->motivo_codigo_snapshot),
                $this->seguro($anulacion->motivo_nombre_snapshot),
                $this->seguro($anulacion->usuario_nombre_snapshot),
                ComprobanteDateFormatter::fechaHora($anulacion->anulado_en, $zona),
                ComprobanteDateFormatter::fecha($anulacion->fecha_imputacion->toDateString(), $zona),
                $anulacion->es_ajuste ? 'Sí' : 'No',
                $this->seguro($anulacion->caja_estado_snapshot),
            ], self::DELIMITER, '"', '');
        }
    }

    private function seguro(?string $valor): string
    {
        $valor = (string) $valor;

        return preg_match('/^[=+\-@]/', $valor) === 1 ? "'".$valor : $valor;
    }
}
