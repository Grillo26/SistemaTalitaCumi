<?php

namespace App\Modules\Pagos\Listeners\Comprobantes;

use App\Modules\Pagos\Events\Comprobantes\ComprobanteAnulacionEmitido;
use App\Modules\Pagos\Events\Comprobantes\ComprobanteEmitido;
use App\Modules\Pagos\Events\Comprobantes\ComprobanteReimpreso;
use App\Modules\Pagos\Exceptions\Comprobantes\ComprobanteAuditUnavailableException;
use App\Modules\Pagos\Models\BitacoraEntry;
use App\Modules\Pagos\Support\PagosModule;
use Throwable;

/**
 * Bitácora de comprobantes (08.02/RF-007, RNF-012).
 *
 * Síncrona y fail-closed. Whitelist: ids, número, tipo y sucursal; sin nombres.
 */
final class RecordComprobanteAudit
{
    public function handle(ComprobanteEmitido|ComprobanteReimpreso|ComprobanteAnulacionEmitido $event): void
    {
        [$accion, $critico] = match (true) {
            $event instanceof ComprobanteEmitido => ['EMITIR', false],
            $event instanceof ComprobanteReimpreso => ['REIMPRIMIR', false],
            $event instanceof ComprobanteAnulacionEmitido => ['EMITIR_ANULACION', true],
        };

        try {
            BitacoraEntry::query()->create([
                'usuario_id' => $event->actorId,
                'sucursal_id' => $event->sucursalId,
                'accion' => $accion,
                'entidad' => 'comprobante',
                'entidad_id' => $event->comprobanteId,
                'datos_anteriores' => null,
                'datos_nuevos' => [
                    'comprobante_id' => $event->comprobanteId,
                    'pago_id' => $event->pagoId,
                    'numero' => $event->numeroVisible,
                    'tipo' => $event->tipo,
                    'sucursal_id' => $event->sucursalId,
                ],
                'motivo' => null,
                'ip' => $event->ip,
                'modulo' => PagosModule::AUDIT_MODULE,
                'resultado' => 'exito',
                'critico' => $critico,
            ]);
        } catch (Throwable $exception) {
            throw new ComprobanteAuditUnavailableException($exception);
        }
    }
}
