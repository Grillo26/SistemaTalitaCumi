<?php

namespace App\Modules\Reportes\Support\Analitica;

/**
 * Exportación CSV compatible con Excel del reporte analítico 9.4.
 */
final class AnaliticaCsvExporter
{
    public const DELIMITER = ';';

    private const HEADERS = [
        'Agrupación',
        'Clave',
        'Etiqueta',
        'Ingresos brutos',
        'Anulaciones',
        'Ingresos netos',
        'Inscripciones',
        'Sesiones programadas',
        'Sesiones atendidas',
        'Sesiones faltadas',
        'Sesiones canceladas',
        'Sesiones pendientes',
        'Sesiones reprogramadas',
        '% asistencia',
        'Ingresos netos anteriores',
        'Variación neta',
        'Variación neta %',
        'Inscripciones anteriores',
        'Variación inscripciones',
        'Sesiones atendidas anteriores',
        'Variación atendidas',
    ];

    /**
     * @param  array<string, mixed>  $reporte
     * @return list<array<int, string|int|float>>
     */
    public function rows(array $reporte): array
    {
        $rows = [];
        $simbolo = (string) ($reporte['moneda_simbolo'] ?? 'Bs');
        $agrupacion = (string) ($reporte['agrupacion_label'] ?? '');

        foreach ($reporte['filas'] ?? [] as $fila) {
            $comparacion = is_array($fila['comparacion'] ?? null) ? $fila['comparacion'] : null;
            $anterior = is_array($comparacion['anterior'] ?? null) ? $comparacion['anterior'] : null;
            $variacion = is_array($comparacion['variacion'] ?? null) ? $comparacion['variacion'] : [];

            $rows[] = [
                $this->seguro($agrupacion),
                (int) ($fila['clave'] ?? 0),
                $this->seguro((string) ($fila['etiqueta'] ?? '')),
                $this->monto($simbolo, (string) ($fila['ingresos_brutos'] ?? '0.00')),
                $this->monto($simbolo, (string) ($fila['anulaciones'] ?? '0.00')),
                $this->monto($simbolo, (string) ($fila['ingresos_netos'] ?? '0.00')),
                (int) ($fila['inscripciones'] ?? 0),
                (int) ($fila['sesiones_programadas'] ?? 0),
                (int) ($fila['sesiones_atendidas'] ?? 0),
                (int) ($fila['sesiones_faltadas'] ?? 0),
                (int) ($fila['sesiones_canceladas'] ?? 0),
                (int) ($fila['sesiones_pendientes'] ?? 0),
                (int) ($fila['sesiones_reprogramadas'] ?? 0),
                (float) ($fila['porcentaje_asistencia'] ?? 0),
                $anterior === null ? '' : $this->monto($simbolo, (string) ($anterior['ingresos_netos'] ?? '0.00')),
                $anterior === null ? '' : $this->monto($simbolo, (string) ($variacion['ingresos_netos']['absoluta'] ?? '0.00')),
                $variacion['ingresos_netos']['porcentaje'] ?? '',
                $anterior === null ? '' : (int) ($anterior['inscripciones'] ?? 0),
                $variacion['inscripciones']['absoluta'] ?? '',
                $anterior === null ? '' : (int) ($anterior['sesiones_atendidas'] ?? 0),
                $variacion['sesiones_atendidas']['absoluta'] ?? '',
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
        return count($reporte['filas'] ?? []);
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
