<?php

namespace App\Modules\Inventario\Contracts;

use App\Modules\Inventario\Models\VentaMaterial;
use App\Modules\Pagos\Contracts\PayableEntityContract;
use App\Modules\Pagos\Contracts\PayableEntityResumen;
use App\Modules\Pagos\Enums\TipoEntidadPago;
use App\Modules\Pagos\Exceptions\PagoEntidadNoEncontradaException;
use App\Modules\Pagos\Exceptions\PagoModuloNoDisponibleException;
use App\Modules\Pagos\Support\Comprobantes\ComprobanteMoneyFormatter;

/**
 * Entidad pagable de 10.3 para el registro de pagos de 8.1.
 *
 * Solo responde para `venta_material`; los demás tipos siguen sin conexión
 * hasta que 06 implemente sus contratos.
 */
final class VentaMaterialPayableEntity implements PayableEntityContract
{
    public function disponible(): bool
    {
        return true;
    }

    public function resumen(TipoEntidadPago $tipo, int $entidadId): PayableEntityResumen
    {
        if ($tipo !== TipoEntidadPago::VENTA_MATERIAL) {
            throw new PagoModuloNoDisponibleException($tipo->label());
        }

        $venta = VentaMaterial::query()
            ->with(['sucursal', 'paciente', 'tutor', 'detalles'])
            ->find($entidadId);

        if ($venta === null) {
            throw new PagoEntidadNoEncontradaException;
        }

        return $this->desde($venta);
    }

    /**
     * @param  list<int>  $sucursalesAccesibles
     * @return list<PayableEntityResumen>
     */
    public function buscar(string $termino, array $sucursalesAccesibles): array
    {
        if ($sucursalesAccesibles === []) {
            return [];
        }

        return VentaMaterial::query()
            ->with(['sucursal', 'paciente', 'tutor', 'detalles'])
            ->whereIn('venta_material.sucursal_id', $sucursalesAccesibles)
            ->where('venta_material.estado', 'pagada')
            ->buscar($termino)
            ->orderByDesc('venta_material.fecha_venta')
            ->orderByDesc('venta_material.id')
            ->limit(30)
            ->get()
            ->map(fn (VentaMaterial $venta): PayableEntityResumen => $this->desde($venta))
            ->values()
            ->all();
    }

    private function desde(VentaMaterial $venta): PayableEntityResumen
    {
        $items = $venta->detalles->map(static fn ($detalle): array => [
            'nombre' => (string) $detalle->nombre_snapshot,
            'cantidad' => (int) $detalle->cantidad,
            'precio_unitario' => (string) $detalle->precio_unitario,
            'precio_texto' => ComprobanteMoneyFormatter::formatear((string) $detalle->precio_unitario),
            'subtotal' => (string) $detalle->subtotal,
            'subtotal_texto' => ComprobanteMoneyFormatter::formatear((string) $detalle->subtotal),
        ])->values()->all();

        return new PayableEntityResumen(
            tipo: TipoEntidadPago::VENTA_MATERIAL,
            id: (int) $venta->id,
            sucursalId: (int) $venta->sucursal_id,
            sucursalCodigo: (string) ($venta->sucursal?->codigo ?? ''),
            sucursalNombre: (string) ($venta->sucursal?->nombre ?? ''),
            pacienteId: (int) $venta->paciente_id,
            pacienteNombre: (string) ($venta->paciente?->nombre_completo ?? ''),
            referencia: 'Venta de materiales #'.$venta->id,
            estado: $venta->estado->value,
            montoEsperado: (string) $venta->total,
            tutorSugeridoId: (int) $venta->tutor_id,
            tutorSugeridoNombre: (string) ($venta->tutor?->nombre_completo ?? ''),
            periodo: $venta->fecha_venta?->toDateString(),
            items: $items,
            comprador: $venta->comprador_nombre,
        );
    }
}
