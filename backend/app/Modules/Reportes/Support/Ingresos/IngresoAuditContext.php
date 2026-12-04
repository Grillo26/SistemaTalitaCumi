<?php

namespace App\Modules\Reportes\Support\Ingresos;

/**
 * Contexto de auditoría del reporte 9.1: solo ids, fechas y filtros, nunca
 * datos clínicos ni contenido de pagos.
 */
final class IngresoAuditContext
{
    /**
     * @param  array<string, mixed>  $data
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public static function filtros(array $data, array $payload): array
    {
        return [
            'tipo' => $payload['periodo']['tipo'] ?? ($data['tipo'] ?? 'diario'),
            'desde' => $payload['periodo']['desde'] ?? null,
            'hasta' => $payload['periodo']['hasta'] ?? null,
            'fecha' => $data['fecha'] ?? null,
            'semana' => $data['semana'] ?? null,
            'sucursal_id' => isset($data['sucursal_id']) && $data['sucursal_id'] !== ''
                ? (int) $data['sucursal_id']
                : null,
            'sucursales' => array_map(
                static fn (array $sucursal): int => (int) $sucursal['id'],
                $payload['sucursales'] ?? [],
            ),
            'consolidado' => (bool) ($payload['consolidado'] ?? false),
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public static function sucursalId(array $payload): ?int
    {
        if ((bool) ($payload['consolidado'] ?? false)) {
            return null;
        }

        return isset($payload['sucursales'][0]['id'])
            ? (int) $payload['sucursales'][0]['id']
            : null;
    }
}
