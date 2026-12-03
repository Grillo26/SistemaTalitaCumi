<?php

namespace App\Modules\Reportes\Support\Vencimientos;

/**
 * Exportación CSV compatible con Excel del reporte 9.3 (RF-007).
 *
 * Usa BOM UTF-8, separador `;` y escape de fórmulas. Respeta exactamente las
 * filas que devuelve el panel.
 */
final class VencimientoCsvExporter
{
    public const DELIMITER = ';';

    private const HEADERS = [
        'Sucursal código',
        'Sucursal',
        'Tipo',
        'Paciente código',
        'Paciente',
        'Tutor',
        'Área',
        'Servicio',
        'Sala / profesional',
        'Fecha inicio',
        'Fecha fin',
        'Días',
        'Estado',
        'Renovada',
        'Retirada',
        'En pausa',
        'Monto esperado',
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
            $referencia = $fila['sala']['nombre']
                ?? $fila['profesional']['nombre_completo']
                ?? '';

            $rows[] = [
                $this->seguro((string) ($fila['sucursal']['codigo'] ?? '')),
                $this->seguro((string) ($fila['sucursal']['nombre'] ?? '')),
                $this->seguro((string) ($fila['tipo_entidad_label'] ?? '')),
                $this->seguro((string) ($fila['paciente']['codigo'] ?? '')),
                $this->seguro((string) ($fila['paciente']['nombre_completo'] ?? '')),
                $this->seguro((string) ($fila['tutor']['nombre_completo'] ?? '')),
                $this->seguro((string) ($fila['area']['nombre'] ?? '')),
                $this->seguro((string) ($fila['servicio']['nombre'] ?? '')),
                $this->seguro((string) $referencia),
                $this->seguro((string) ($fila['fecha_inicio'] ?? '')),
                $this->seguro((string) ($fila['fecha_fin'] ?? '')),
                (int) ($fila['dias'] ?? 0),
                $this->seguro((string) ($fila['estado_label'] ?? '')),
                ($fila['renovada'] ?? false) ? 'Sí' : 'No',
                ($fila['retirada'] ?? false) ? 'Sí' : 'No',
                ($fila['en_pausa'] ?? false) ? 'Sí' : 'No',
                trim($simbolo.' '.bcadd((string) ($fila['monto_esperado'] ?? '0.00'), '0', 2)),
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

    private function seguro(?string $valor): string
    {
        $valor = (string) $valor;

        return preg_match('/^[=+\-@]/', $valor) === 1 ? "'".$valor : $valor;
    }
}
