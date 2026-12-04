<?php

namespace App\Modules\Reportes\Support\Ingresos;

/**
 * Exportación CSV compatible con Excel del reporte 9.1 (RF-009, CA-008).
 *
 * Usa BOM UTF-8, separador `;` y escape de fórmulas, igual que el resto del
 * sistema. La columna `seccion` permite filtrar el archivo en Excel.
 */
final class IngresoCsvExporter
{
    public const DELIMITER = ';';

    private const HEADERS = [
        'Sección',
        'Sucursal código',
        'Sucursal',
        'Fecha',
        'Concepto',
        'Concepto detalle',
        'Medio de pago',
        'Cantidad',
        'Bruto',
        'Anulado',
        'Neto',
    ];

    /**
     * @param  array<string, mixed>  $reporte
     * @return list<array<int, string|int>>
     */
    public function rows(array $reporte): array
    {
        $rows = [];
        $consolidado = (bool) ($reporte['consolidado'] ?? false);
        $sucursalCodigo = '';
        $sucursalNombre = 'Consolidado';

        if (! $consolidado && isset($reporte['sucursales'][0])) {
            $sucursalCodigo = (string) ($reporte['sucursales'][0]['codigo'] ?? '');
            $sucursalNombre = (string) ($reporte['sucursales'][0]['nombre'] ?? '');
        }

        $periodo = $reporte['periodo'] ?? [];
        $fechaPeriodo = (string) ($periodo['desde'] ?? '').' a '.(string) ($periodo['hasta'] ?? '');

        $resumen = $reporte['resumen'] ?? [];

        foreach ($resumen['por_medio'] ?? [] as $medio) {
            $rows[] = $this->fila(
                'RESUMEN',
                $sucursalCodigo,
                $sucursalNombre,
                $fechaPeriodo,
                'TOTAL',
                'Total por medio',
                (string) ($medio['nombre'] ?? $medio['codigo'] ?? ''),
                (int) ($medio['cantidad'] ?? 0),
                (string) ($medio['bruto'] ?? '0.00'),
                (string) ($medio['anulado'] ?? '0.00'),
                (string) ($medio['neto'] ?? '0.00'),
            );
        }

        $rows[] = $this->fila(
            'RESUMEN',
            $sucursalCodigo,
            $sucursalNombre,
            $fechaPeriodo,
            'TOTAL',
            'Total general',
            '',
            (int) ($resumen['pagos_cantidad'] ?? 0),
            (string) ($resumen['bruto'] ?? '0.00'),
            (string) ($resumen['anulado'] ?? '0.00'),
            (string) ($resumen['neto'] ?? '0.00'),
        );

        foreach ($reporte['por_concepto'] ?? [] as $concepto) {
            foreach ($concepto['por_medio'] ?? [] as $codigo => $medio) {
                $rows[] = $this->fila(
                    'CONCEPTO',
                    $sucursalCodigo,
                    $sucursalNombre,
                    $fechaPeriodo,
                    (string) ($concepto['concepto'] ?? ''),
                    (string) ($concepto['label'] ?? ''),
                    (string) $codigo,
                    (int) ($medio['cantidad'] ?? 0),
                    (string) ($medio['bruto'] ?? '0.00'),
                    (string) ($medio['anulado'] ?? '0.00'),
                    (string) ($medio['neto'] ?? '0.00'),
                );
            }
        }

        foreach ($reporte['por_dia'] ?? [] as $dia) {
            foreach ($dia['por_medio'] ?? [] as $codigo => $medio) {
                $rows[] = $this->fila(
                    'DIA',
                    $sucursalCodigo,
                    $sucursalNombre,
                    (string) ($dia['fecha'] ?? ''),
                    'TOTAL',
                    'Total del día',
                    (string) $codigo,
                    (int) ($medio['cantidad'] ?? 0),
                    (string) ($medio['bruto'] ?? '0.00'),
                    (string) ($medio['anulado'] ?? '0.00'),
                    (string) ($medio['neto'] ?? '0.00'),
                );
            }
        }

        foreach ($reporte['anulaciones']['por_motivo'] ?? [] as $motivo) {
            $rows[] = $this->fila(
                'ANULACION',
                $sucursalCodigo,
                $sucursalNombre,
                $fechaPeriodo,
                'ANULACION',
                (string) ($motivo['motivo_nombre'] ?? $motivo['motivo_codigo'] ?? ''),
                '',
                (int) ($motivo['cantidad'] ?? 0),
                '0.00',
                (string) ($motivo['monto'] ?? '0.00'),
                '-'.(string) ($motivo['monto'] ?? '0.00'),
            );
        }

        foreach ($reporte['saldos_pendientes']['por_concepto'] ?? [] as $saldo) {
            $rows[] = $this->fila(
                'SALDO_CONCEPTO',
                $sucursalCodigo,
                $sucursalNombre,
                (string) ($periodo['desde'] ?? ''),
                (string) ($saldo['concepto'] ?? ''),
                (string) ($saldo['label'] ?? ''),
                '',
                (int) ($saldo['cantidad'] ?? 0),
                '0.00',
                '0.00',
                (string) ($saldo['monto'] ?? '0.00'),
            );
        }

        foreach ($reporte['saldos_pendientes']['items'] ?? [] as $item) {
            $rows[] = $this->fila(
                'SALDO_PENDIENTE',
                (string) ($item['sucursal_codigo'] ?? ''),
                (string) ($item['sucursal_nombre'] ?? ''),
                (string) ($item['fecha_inicio'] ?? ''),
                (string) ($item['tipo_entidad'] ?? ''),
                (string) ($item['paciente_nombre'] ?? ''),
                '',
                1,
                (string) ($item['monto_esperado'] ?? '0.00'),
                (string) ($item['pagado'] ?? '0.00'),
                (string) ($item['saldo'] ?? '0.00'),
            );
        }

        foreach ($reporte['por_sucursal'] ?? [] as $sucursal) {
            foreach ($sucursal['resumen']['por_medio'] ?? [] as $codigo => $medio) {
                $rows[] = $this->fila(
                    'SUCURSAL',
                    (string) ($sucursal['codigo'] ?? ''),
                    (string) ($sucursal['nombre'] ?? ''),
                    $fechaPeriodo,
                    'TOTAL',
                    'Total por sucursal',
                    (string) $codigo,
                    (int) ($medio['cantidad'] ?? 0),
                    (string) ($medio['bruto'] ?? '0.00'),
                    (string) ($medio['anulado'] ?? '0.00'),
                    (string) ($medio['neto'] ?? '0.00'),
                );
            }

            foreach ($sucursal['por_concepto'] ?? [] as $concepto) {
                foreach ($concepto['por_medio'] ?? [] as $codigo => $medio) {
                    $rows[] = $this->fila(
                        'SUCURSAL_CONCEPTO',
                        (string) ($sucursal['codigo'] ?? ''),
                        (string) ($sucursal['nombre'] ?? ''),
                        $fechaPeriodo,
                        (string) ($concepto['concepto'] ?? ''),
                        (string) ($concepto['label'] ?? ''),
                        (string) $codigo,
                        (int) ($medio['cantidad'] ?? 0),
                        (string) ($medio['bruto'] ?? '0.00'),
                        (string) ($medio['anulado'] ?? '0.00'),
                        (string) ($medio['neto'] ?? '0.00'),
                    );
                }
            }
        }

        return $rows;
    }

    /**
     * @param  resource  $handle
     */
    public function write(array $reporte, mixed $handle): void
    {
        fwrite($handle, "\xEF\xBB\xBF");
        fputcsv($handle, self::HEADERS, self::DELIMITER, '"', '');

        foreach ($this->rows($reporte) as $row) {
            fputcsv($handle, $row, self::DELIMITER, '"', '');
        }
    }

    /**
     * @param  array<string, mixed>  $reporte
     */
    public function count(array $reporte): int
    {
        return count($this->rows($reporte));
    }

    /**
     * @return array<int, string|int>
     */
    private function fila(
        string $seccion,
        string $sucursalCodigo,
        string $sucursalNombre,
        string $fecha,
        string $concepto,
        string $conceptoDetalle,
        string $medio,
        int $cantidad,
        string $bruto,
        string $anulado,
        string $neto,
    ): array {
        return [
            $this->seguro($seccion),
            $this->seguro($sucursalCodigo),
            $this->seguro($sucursalNombre),
            $this->seguro($fecha),
            $this->seguro($concepto),
            $this->seguro($conceptoDetalle),
            $this->seguro($medio),
            $cantidad,
            $bruto,
            $anulado,
            $neto,
        ];
    }

    private function seguro(?string $valor): string
    {
        $valor = (string) $valor;

        return preg_match('/^[=+\-@]/', $valor) === 1 ? "'".$valor : $valor;
    }
}
