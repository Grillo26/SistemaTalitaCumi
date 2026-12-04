<?php

namespace App\Modules\Pagos\Actions\Comprobantes;

use App\Models\User;
use App\Modules\Pagos\Enums\TipoComprobante;
use App\Modules\Pagos\Events\Comprobantes\ComprobanteAnulacionEmitido;
use App\Modules\Pagos\Exceptions\Comprobantes\ComprobanteAnulacionDuplicadaException;
use App\Modules\Pagos\Exceptions\Comprobantes\ComprobanteAnulacionInvalidaException;
use App\Modules\Pagos\Exceptions\Comprobantes\ComprobanteConfiguracionIncompletaException;
use App\Modules\Pagos\Models\Comprobante;
use App\Modules\Pagos\Models\Pago;
use App\Modules\Pagos\Support\Comprobantes\ComprobanteDateFormatter;
use App\Modules\Pagos\Support\Comprobantes\ComprobanteSettings;
use App\Modules\Pagos\Support\PagoNumberFormatter;
use App\Modules\Seguridad\Contracts\UserDirectoryContract;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * [08.02] Emisión del comprobante de anulación (RF-010, RN-004).
 *
 * Action invocable por 8.4 dentro de su transacción. Vincula el comprobante
 * original. Solo se permite sobre un pago anulado y una vez por pago.
 */
final class EmitirComprobanteAnulacionAction
{
    public function __construct(
        private readonly ComprobanteSettings $settings,
        private readonly UserDirectoryContract $users,
    ) {}

    public function __invoke(
        Pago $pago,
        string $motivo,
        CarbonInterface $fechaAnulacion,
        User $actor,
        ?string $ip = null,
    ): Comprobante {
        if ($pago->estado->value !== 'anulado') {
            throw new ComprobanteAnulacionInvalidaException('El pago no está anulado.');
        }

        $motivo = trim($motivo);

        if ($motivo === '') {
            throw new ComprobanteAnulacionInvalidaException('El motivo de anulación es obligatorio.');
        }

        $original = Comprobante::query()
            ->whereIn('tipo', [TipoComprobante::PAGO->value, TipoComprobante::VENTA->value])
            ->where('pago_id', $pago->id)
            ->first();

        if ($original === null) {
            throw new ComprobanteAnulacionInvalidaException('El pago no tiene comprobante original.');
        }

        if (Comprobante::query()
            ->where('tipo', TipoComprobante::ANULACION->value)
            ->where('pago_id', $pago->id)
            ->exists()) {
            throw new ComprobanteAnulacionDuplicadaException;
        }

        $config = $this->settings->datos();
        $zona = $config['zona'];
        $usuario = $this->users->nombre($actor->id);
        $contenido = (array) $original->contenido;

        return DB::transaction(function () use ($pago, $motivo, $fechaAnulacion, $actor, $ip, $config, $zona, $usuario, $contenido, $original): Comprobante {
            DB::table('secuencia_comprobante')->insertOrIgnore([
                'sucursal_id' => $pago->sucursal_id,
                'tipo' => 'anulacion',
                'ultimo_numero' => 0,
            ]);

            $secuencia = DB::table('secuencia_comprobante')
                ->where('sucursal_id', $pago->sucursal_id)
                ->where('tipo', 'anulacion')
                ->lockForUpdate()
                ->first();

            if ($secuencia === null) {
                throw new ComprobanteConfiguracionIncompletaException(['secuencia_comprobante']);
            }

            $numero = (int) $secuencia->ultimo_numero + 1;
            $formateado = PagoNumberFormatter::formatear($config['prefijo'], $config['formato'], $numero);
            $visible = $pago->sucursal_codigo_snapshot.'-AN-'.$formateado;

            $contenido['numero'] = ['correlativo' => $formateado, 'visible' => $visible];
            $contenido['fecha_emision'] = ComprobanteDateFormatter::fechaHora(now($zona), $zona);
            $contenido['anulacion'] = [
                'motivo' => $motivo,
                'fecha' => ComprobanteDateFormatter::fechaHora($fechaAnulacion, $zona),
                'usuario' => $usuario,
            ];
            $contenido['original'] = [
                'numero_visible' => $original->numero_visible,
                'fecha' => (string) ($contenido['fecha_pago'] ?? ''),
            ];

            $comprobante = Comprobante::query()->create([
                'tipo' => TipoComprobante::ANULACION->value,
                'pago_id' => $pago->id,
                'comprobante_origen_id' => $original->id,
                'sucursal_id' => $pago->sucursal_id,
                'paciente_id' => $pago->paciente_id,
                'numero_correlativo' => $formateado,
                'numero_visible' => $visible,
                'fecha_emision' => now(),
                'usuario_emision_id' => $actor->id,
                'contenido' => $contenido,
            ]);

            DB::table('secuencia_comprobante')
                ->where('sucursal_id', $pago->sucursal_id)
                ->where('tipo', 'anulacion')
                ->update(['ultimo_numero' => $numero]);

            event(new ComprobanteAnulacionEmitido(
                comprobanteId: (int) $comprobante->id,
                pagoId: (int) $pago->id,
                sucursalId: (int) $pago->sucursal_id,
                numeroVisible: $visible,
                actorId: (int) $actor->id,
                ip: $ip,
            ));

            return $comprobante->refresh();
        });
    }
}
