<?php

namespace App\Modules\Pagos\Support\Comprobantes;

use App\Modules\Organizacion\Contracts\BranchDirectoryContract;
use App\Modules\Pagos\Contracts\Comprobantes\ComprobanteContenido;
use App\Modules\Pagos\Contracts\PayableEntityResumen;
use App\Modules\Pagos\Models\MedioPago;
use App\Modules\Pagos\Models\Pago;
use App\Modules\Pagos\Support\PagoSnapshot;
use App\Modules\Seguridad\Contracts\UserDirectoryContract;

/**
 * Construye el snapshot inmutable que se imprime (08.02/RF-002).
 *
 * Los datos vivos se leen solo al emitir. Las reimpresiones usan `contenido`.
 */
final class ComprobanteSnapshotBuilder
{
    public function __construct(
        private readonly ComprobanteSettings $settings,
        private readonly BranchDirectoryContract $branches,
        private readonly UserDirectoryContract $users,
        private readonly ComprobanteLogoStorage $logos,
    ) {}

    public function build(Pago $pago, PayableEntityResumen $entidad): ComprobanteContenido
    {
        $config = $this->settings->datos();
        $zona = $config['zona'];
        $branch = $this->branches->datosComprobante((int) $pago->sucursal_id);
        $usuario = $this->users->nombre((int) $pago->usuario_registro_id);
        $logo = $this->logos->copiar($config['logo']);
        $medio = MedioPago::query()->where('codigo', $pago->medio_pago)->value('nombre') ?? $pago->medio_pago;

        $saldo = bcadd((string) $pago->saldo_resultante, '0', 2);
        $saldoTexto = bccomp($saldo, '0.00', 2) > 0 ? ComprobanteMoneyFormatter::formatear($saldo) : null;

        return new ComprobanteContenido(
            centro: [
                'nombre' => $config['nombre_centro'],
                'direccion' => $config['direccion_centro'],
                'telefono' => $config['telefono_centro'],
            ],
            sucursal: [
                'codigo' => $branch->codigo,
                'nombre' => $branch->nombre,
                'direccion' => $branch->direccion,
                'telefono' => $branch->telefono,
            ],
            numero: [
                'correlativo' => (string) $pago->numero_correlativo,
                'visible' => PagoSnapshot::numeroComprobante($pago),
            ],
            fechaPago: ComprobanteDateFormatter::fecha($pago->fecha_pago->toDateString(), $zona),
            fechaEmision: ComprobanteDateFormatter::fechaHora(now($zona), $zona),
            pacienteNombre: (string) $pago->paciente_nombre_snapshot,
            tutorNombre: (string) $pago->tutor_nombre_snapshot,
            concepto: $entidad->referencia,
            periodo: $entidad->periodo,
            montoValor: (string) $pago->monto,
            montoTexto: ComprobanteMoneyFormatter::formatear((string) $pago->monto),
            medioCodigo: (string) $pago->medio_pago,
            medioNombre: (string) $medio,
            usuarioNombre: $usuario,
            saldoValor: bccomp($saldo, '0.00', 2) > 0 ? $saldo : null,
            saldoTexto: $saldoTexto,
            leyenda: $config['leyenda'],
            moneda: ['codigo' => $config['moneda'], 'simbolo' => $config['moneda_simbolo']],
            logo: $logo,
            referenciaPago: $pago->referencia_pago,
            items: $entidad->items,
            comprador: $entidad->comprador,
        );
    }
}
