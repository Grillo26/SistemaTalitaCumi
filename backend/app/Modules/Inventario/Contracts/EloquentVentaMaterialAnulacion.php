<?php

namespace App\Modules\Inventario\Contracts;

use App\Modules\Inventario\Events\VentaMaterialAnulada;
use App\Modules\Inventario\Exceptions\VentaMaterialNotFoundException;
use App\Modules\Inventario\Models\VentaMaterial;
use App\Modules\Inventario\Support\VentaMaterialSnapshot;
use App\Modules\Pagos\Contracts\Anulaciones\VentaMaterialAnulacionContract;
use App\Modules\Pagos\Enums\EstadoPago;
use App\Modules\Pagos\Models\Pago;
use Illuminate\Support\Facades\DB;

/**
 * Reposición de stock y cierre comercial de una venta anulada (10.3/RF-009).
 *
 * Se invoca desde 8.4 dentro de la transacción de anulación del pago. También
 * funciona si la anulación se origina en el módulo de ventas.
 */
final class EloquentVentaMaterialAnulacion implements VentaMaterialAnulacionContract
{
    public function __construct(private readonly MaterialStockContract $stock) {}

    public function disponible(): bool
    {
        return true;
    }

    public function registrarDevolucionPorAnulacion(
        int $ventaMaterialId,
        int $pagoId,
        string $motivoCodigo,
        ?string $observaciones,
        int $usuarioId,
    ): void {
        DB::transaction(function () use (
            $ventaMaterialId,
            $pagoId,
            $motivoCodigo,
            $observaciones,
            $usuarioId,
        ): void {
            $venta = VentaMaterial::query()
                ->with('detalles')
                ->whereKey($ventaMaterialId)
                ->lockForUpdate()
                ->first();

            if ($venta === null) {
                throw new VentaMaterialNotFoundException($ventaMaterialId);
            }

            $pago = Pago::query()->whereKey($pagoId)->first();

            if ($pago !== null && $pago->estado === EstadoPago::ANULADO && $venta->estado->value === 'anulada') {
                return;
            }

            if ($venta->estado->value === 'anulada') {
                return;
            }

            $antes = VentaMaterialSnapshot::venta($venta);
            $motivoMovimiento = trim($motivoCodigo.' '.($observaciones ?? ''));
            $motivoMovimiento = $motivoMovimiento === '' ? 'Anulación de venta' : $motivoMovimiento;

            foreach ($venta->detalles as $detalle) {
                $this->stock->reponer(
                    materialId: (int) $detalle->material_id,
                    sucursalId: (int) $venta->sucursal_id,
                    cantidad: (int) $detalle->cantidad,
                    usuarioId: $usuarioId,
                    referenciaTipo: 'venta_material',
                    referenciaId: (int) $venta->id,
                    motivo: $motivoMovimiento,
                );
            }

            $venta->estado = 'anulada';
            $venta->anulada_en = now();
            $venta->anulada_por = $usuarioId;
            $venta->motivo_anulacion = $motivoCodigo;
            $venta->observaciones_anulacion = $observaciones;
            $venta->save();

            $venta->load(['detalles', 'paciente', 'tutor']);

            event(new VentaMaterialAnulada(
                ventaId: (int) $venta->id,
                before: $antes,
                snapshot: [
                    'id' => (int) $venta->id,
                    'sucursal_id' => (int) $venta->sucursal_id,
                    'paciente_id' => (int) $venta->paciente_id,
                    'tutor_id' => (int) $venta->tutor_id,
                    'total' => (string) $venta->total,
                    'estado' => 'anulada',
                    'motivo' => $motivoCodigo,
                    'observaciones' => $observaciones,
                    'items' => $venta->detalles->map(static fn ($detalle): array => [
                        'material_id' => (int) $detalle->material_id,
                        'cantidad' => (int) $detalle->cantidad,
                    ])->values()->all(),
                ],
                actorId: $usuarioId,
                ip: null,
            ));
        });
    }
}
