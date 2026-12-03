<?php

namespace App\Modules\Pagos\Listeners\Comprobantes;

use App\Modules\Pagos\Actions\Comprobantes\EmitirComprobantePagoAction;
use App\Modules\Pagos\Events\PagoRegistrado;
use App\Modules\Pagos\Models\Pago;

/**
 * Emite un comprobante por cada pago registrado, dentro de la transacción de
 * 08.01 (08.02/RF-001, CU-01 FE-01).
 */
final class EmitirComprobantesDesdePago
{
    public function __construct(private readonly EmitirComprobantePagoAction $emitir) {}

    public function handle(PagoRegistrado $event): void
    {
        $ids = array_map(
            static fn (array $pago): int => (int) ($pago['id'] ?? 0),
            $event->pagos,
        );

        $pagos = Pago::query()
            ->whereIn('id', array_filter($ids))
            ->orderBy('id')
            ->get();

        foreach ($pagos as $pago) {
            ($this->emitir)($pago, $event->actorId, $event->ip);
        }
    }
}
