<?php

namespace App\Modules\Pagos\Rules\Comprobantes;

/**
 * Normalización pura del número de comprobante para búsqueda (08.02/RF-009).
 */
final class NormalizarNumeroComprobanteRule
{
    public static function normalizar(string $valor): string
    {
        $normalizado = mb_strtoupper(trim($valor));
        $normalizado = preg_replace('/\s+/u', '-', $normalizado) ?? $normalizado;
        $normalizado = preg_replace('/-+/u', '-', $normalizado) ?? $normalizado;
        $normalizado = trim(str_replace(['#', 'N°', 'Nº'], '', $normalizado), '-');

        return $normalizado;
    }

    public static function soloDigitos(string $valor): bool
    {
        return $valor !== '' && ctype_digit($valor);
    }

    public static function anchoNumero(?string $formato): int
    {
        if ($formato !== null && preg_match('/\{numero:(\d+)\}/', $formato, $matches) === 1) {
            return max(1, (int) $matches[1]);
        }

        return 1;
    }
}
