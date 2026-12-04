<?php

namespace App\Modules\Pagos\Actions\Comprobantes;

use App\Modules\Pagos\Contracts\PayableEntityContract;
use App\Modules\Pagos\Enums\TipoComprobante;
use App\Modules\Pagos\Enums\TipoEntidadPago;
use App\Modules\Pagos\Events\Comprobantes\ComprobanteEmitido;
use App\Modules\Pagos\Exceptions\Comprobantes\ComprobanteEntidadInvalidaException;
use App\Modules\Pagos\Models\Comprobante;
use App\Modules\Pagos\Models\Pago;
use App\Modules\Pagos\Support\Comprobantes\ComprobanteSnapshotBuilder;
use App\Modules\Pagos\Support\PagoPresenter;
use App\Modules\Pagos\Support\PagoSnapshot;
use Illuminate\Support\Facades\DB;

/**
 * [08.02] Emite el comprobante de un pago dentro de la transacción de 08.01.
 * Un pago, un comprobante (RN-001). Idempotente por `(tipo,pago_id)`.
 */
final class EmitirComprobantePagoAction
{
    public function __construct(
        private readonly PayableEntityContract $entidades,
        private readonly ComprobanteSnapshotBuilder $snapshot,
    ) {}

    public function __invoke(Pago $pago, ?int $actorId = null, ?string $ip = null): Comprobante
    {
        $tipo = $pago->venta_material_id !== null
            ? TipoComprobante::VENTA
            : TipoComprobante::PAGO;

        $existente = Comprobante::query()
            ->where('tipo', $tipo->value)
            ->where('pago_id', $pago->id)
            ->first();

        if ($existente !== null) {
            return $existente;
        }

        $entidadRef = PagoPresenter::entidad($pago);

        if ($entidadRef['tipo'] === null || $entidadRef['id'] === null) {
            throw new ComprobanteEntidadInvalidaException;
        }

        $entidad = $this->entidades->resumen(
            TipoEntidadPago::from((string) $entidadRef['tipo']),
            (int) $entidadRef['id'],
        );

        $contenido = $this->snapshot->build($pago, $entidad);
        $actorId ??= (int) $pago->usuario_registro_id;

        return DB::transaction(function () use ($pago, $contenido, $actorId, $ip, $tipo): Comprobante {
            $comprobante = Comprobante::query()->create([
                'tipo' => $tipo->value,
                'pago_id' => $pago->id,
                'sucursal_id' => $pago->sucursal_id,
                'paciente_id' => $pago->paciente_id,
                'numero_correlativo' => $pago->numero_correlativo,
                'numero_visible' => PagoSnapshot::numeroComprobante($pago),
                'fecha_emision' => now(),
                'usuario_emision_id' => $actorId,
                'contenido' => $contenido->toArray(),
            ]);

            event(new ComprobanteEmitido(
                comprobanteId: (int) $comprobante->id,
                pagoId: (int) $pago->id,
                sucursalId: (int) $pago->sucursal_id,
                numeroVisible: (string) $comprobante->numero_visible,
                tipo: $tipo->value,
                actorId: $actorId,
                ip: $ip,
            ));

            return $comprobante->refresh();
        });
    }
}
