<?php

namespace App\Modules\Inventario\Support;

use App\Modules\Inventario\Models\VentaMaterial;
use Illuminate\Database\Eloquent\Collection;

/**
 * Exportación CSV compatible con Excel del reporte de ventas (10.3/RF-015).
 */
final class VentaCsvExporter
{
    public const DELIMITER = ';';

    private const HEADERS = [
        'Venta',
        'Fecha',
        'Sucursal',
        'Paciente',
        'Tutor',
        'Comprador',
        'Material',
        'Cantidad',
        'Precio unitario (Bs.)',
        'Subtotal (Bs.)',
        'Total venta (Bs.)',
        'Medio de pago',
        'Referencia',
        'Estado',
    ];

    /**
     * @param  Collection<int, VentaMaterial>  $ventas
     * @param  resource  $handle
     */
    public function escribir(Collection $ventas, mixed $handle): void
    {
        fwrite($handle, "\xEF\xBB\xBF");
        fputcsv($handle, self::HEADERS, self::DELIMITER, '"', '');

        foreach ($ventas as $venta) {
            $fila = VentaReportePresenter::venta($venta);

            foreach ($fila['items'] as $item) {
                fputcsv($handle, [
                    $fila['id'],
                    $fila['fecha_venta'],
                    $this->seguro($fila['sucursal']),
                    $this->seguro($fila['paciente']),
                    $this->seguro($fila['tutor']),
                    $this->seguro($fila['comprador']),
                    $this->seguro($item['material']),
                    $item['cantidad'],
                    $item['precio_numero'],
                    $item['subtotal_numero'],
                    $fila['total_numero'],
                    $fila['medio_pago'],
                    $this->seguro((string) ($fila['referencia_pago'] ?? '')),
                    $fila['estado_label'],
                ], self::DELIMITER, '"', '');
            }
        }
    }

    private function seguro(?string $valor): string
    {
        $valor = (string) $valor;

        return preg_match('/^[=+\-@]/', $valor) === 1 ? "'".$valor : $valor;
    }
}
