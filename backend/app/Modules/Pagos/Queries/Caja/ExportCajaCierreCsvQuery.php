<?php

namespace App\Modules\Pagos\Queries\Caja;

use App\Modules\Pagos\Models\CajaCierre;

/**
 * [08.03/RNF-010] Exportación CSV del detalle de un cierre.
 *
 * BOM UTF-8, separador `;`, escape de fórmulas y sin nombres de pacientes.
 * Los datos salen del snapshot inmutable, no de tablas vivas.
 */
final class ExportCajaCierreCsvQuery
{
    public const DELIMITER = ';';

    public function count(CajaCierre $cierre): int
    {
        $contenido = (array) $cierre->contenido;

        return count((array) ($contenido['pagos'] ?? [])) + count((array) ($contenido['gastos'] ?? []));
    }

    /**
     * @param  resource  $handle
     */
    public function write(CajaCierre $cierre, mixed $handle): void
    {
        $contenido = (array) $cierre->contenido;

        fwrite($handle, "\xEF\xBB\xBF");
        fputcsv($handle, [
            'Tipo',
            'Número / Motivo',
            'Medio / Código',
            'Monto',
            'Estado',
            'Referencia / Comprobante',
            'Fecha',
        ], self::DELIMITER, '"', '');

        foreach ((array) ($contenido['pagos'] ?? []) as $pago) {
            fputcsv($handle, [
                'PAGO',
                $this->seguro((string) ($pago['numero'] ?? '')),
                $this->seguro((string) ($pago['medio'] ?? '')),
                (string) ($pago['monto'] ?? '0.00'),
                (string) ($pago['estado'] ?? ''),
                $this->seguro((string) ($pago['referencia'] ?? '')),
                (string) ($pago['fecha'] ?? ''),
            ], self::DELIMITER, '"', '');
        }

        foreach ((array) ($contenido['gastos'] ?? []) as $gasto) {
            fputcsv($handle, [
                'GASTO',
                $this->seguro((string) ($gasto['motivo'] ?? '')),
                $this->seguro((string) ($gasto['motivo_codigo'] ?? '')),
                (string) ($gasto['monto'] ?? '0.00'),
                (string) ($gasto['estado'] ?? ''),
                $this->seguro((string) ($gasto['comprobante'] ?? 'Sin respaldo')),
                (string) ($contenido['fecha_iso'] ?? ''),
            ], self::DELIMITER, '"', '');
        }
    }

    private function seguro(?string $valor): string
    {
        $valor = (string) $valor;

        return preg_match('/^[=+\-@]/', $valor) === 1 ? "'".$valor : $valor;
    }
}
