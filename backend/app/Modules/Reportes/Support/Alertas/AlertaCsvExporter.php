<?php

namespace App\Modules\Reportes\Support\Alertas;

/**
 * Exportación CSV compatible con Excel del panel 9.2 (RF-013).
 *
 * Respeta el mismo conjunto de filas que el panel. El teléfono solo aparece
 * si el panel lo devolvió (permiso `tutor.ver_contacto`).
 */
final class AlertaCsvExporter
{
    public const DELIMITER = ';';

    private const HEADERS = [
        'Sucursal código',
        'Sucursal',
        'Tipo de alerta',
        'Tipo de referencia',
        'Paciente código',
        'Paciente',
        'Tutor',
        'Teléfono',
        'Concepto',
        'Referencia',
        'Fecha de referencia',
        'Días',
        'Estado',
        'Motivos',
        'Monto',
        'Pagado',
        'Saldo',
        'Atendida',
        'Atendida en',
        'Observación',
    ];

    /**
     * @param  array<string, mixed>  $reporte
     * @return list<array<int, string|int>>
     */
    public function rows(array $reporte): array
    {
        $rows = [];
        $simbolo = (string) ($reporte['moneda_simbolo'] ?? 'Bs');

        foreach ($reporte['data'] ?? [] as $fila) {
            $motivos = implode(', ', array_map(
                static fn (string $motivo): string => match ($motivo) {
                    'vencimiento' => 'Vencimiento',
                    'saldo_pendiente' => 'Saldo pendiente',
                    default => $motivo,
                },
                (array) ($fila['motivos'] ?? []),
            ));

            $rows[] = [
                $this->seguro((string) ($fila['sucursal']['codigo'] ?? '')),
                $this->seguro((string) ($fila['sucursal']['nombre'] ?? '')),
                $this->seguro((string) ($fila['tipo_alerta_label'] ?? '')),
                $this->seguro((string) ($fila['referencia_tipo_label'] ?? '')),
                $this->seguro((string) ($fila['paciente']['codigo'] ?? '')),
                $this->seguro((string) ($fila['paciente']['nombre_completo'] ?? '')),
                $this->seguro((string) ($fila['tutor']['nombre_completo'] ?? '')),
                $this->seguro((string) ($fila['tutor']['telefono'] ?? '')),
                $this->seguro((string) ($fila['concepto'] ?? '')),
                $this->seguro((string) ($fila['referencia'] ?? '')),
                $this->seguro((string) ($fila['fecha_referencia'] ?? '')),
                (int) ($fila['dias'] ?? 0),
                $this->seguro((string) ($fila['estado_label'] ?? '')),
                $this->seguro($motivos),
                $this->monto($simbolo, (string) ($fila['monto'] ?? '0.00')),
                $this->monto($simbolo, (string) ($fila['pagado'] ?? '0.00')),
                $this->monto($simbolo, (string) ($fila['saldo'] ?? '0.00')),
                ($fila['atendida'] ?? false) ? 'Sí' : 'No',
                $this->seguro((string) ($fila['atencion']['atendida_en'] ?? '')),
                $this->seguro((string) ($fila['atencion']['observacion'] ?? '')),
            ];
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
        return count($reporte['data'] ?? []);
    }

    private function monto(string $simbolo, string $valor): string
    {
        return trim($simbolo.' '.bcadd($valor, '0', 2));
    }

    private function seguro(?string $valor): string
    {
        $valor = (string) $valor;

        return preg_match('/^[=+\-@]/', $valor) === 1 ? "'".$valor : $valor;
    }
}
