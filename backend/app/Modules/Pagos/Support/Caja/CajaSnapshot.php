<?php

namespace App\Modules\Pagos\Support\Caja;

use App\Models\User;
use App\Modules\Organizacion\Contracts\BranchDirectoryContract;
use App\Modules\Pagos\Models\Caja;
use App\Modules\Pagos\Models\CajaGasto;
use App\Modules\Pagos\Models\Pago;
use App\Modules\Pagos\Models\PagoAnulacion;
use App\Modules\Pagos\Support\Comprobantes\ComprobanteDateFormatter;
use App\Modules\Pagos\Support\Comprobantes\ComprobanteMoneyFormatter;
use App\Modules\Seguridad\Contracts\UserDirectoryContract;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * Snapshot inmutable del acta de cierre (08.03/RF-009, RN-010, RNF-005).
 *
 * Solo contiene totales, pagos (sin pacientes), gastos, usuarios y leyenda.
 * Con este snapshot se reimprime el acta aunque cambien los datos vivos.
 */
final class CajaSnapshot
{
    public function __construct(
        private readonly CajaSettings $settings,
        private readonly BranchDirectoryContract $branches,
        private readonly UserDirectoryContract $users,
    ) {}

    /**
     * @param  Collection<int, Pago>  $pagos
     * @param  Collection<int, CajaGasto>  $gastos
     * @param  Collection<int, PagoAnulacion>|null  $anulaciones
     * @return array<string, mixed>
     */
    public function build(
        Caja $caja,
        CajaTotales $totales,
        Collection $pagos,
        Collection $gastos,
        User $actor,
        CarbonInterface $cerradoEn,
        int $versionCierre,
        ?string $montoContado = null,
        ?string $diferencia = null,
        ?Collection $anulaciones = null,
    ): array {
        $config = $this->settings->datos();
        $zona = $config['zona'];
        $sucursal = $this->branches->datosComprobante((int) $caja->sucursal_id);

        $reapertura = null;

        if ($caja->reabierta_por !== null) {
            $reapertura = [
                'usuario' => $this->nombreUsuario((int) $caja->reabierta_por),
                'fecha' => $caja->reabierta_en !== null
                    ? ComprobanteDateFormatter::fechaHora($caja->reabierta_en, $zona)
                    : null,
                'motivo' => $caja->reapertura_motivo,
            ];
        }

        return [
            'centro' => [
                'nombre' => $config['centro']['nombre'],
                'direccion' => $config['centro']['direccion'],
                'telefono' => $config['centro']['telefono'],
            ],
            'sucursal' => [
                'codigo' => $sucursal->codigo,
                'nombre' => $sucursal->nombre,
                'direccion' => $sucursal->direccion,
                'telefono' => $sucursal->telefono,
            ],
            'fecha' => ComprobanteDateFormatter::fecha($caja->fecha->toDateString(), $zona),
            'fecha_iso' => $caja->fecha->toDateString(),
            'version' => $versionCierre,
            'monto_inicial' => (string) $caja->monto_inicial,
            'monto_inicial_texto' => ComprobanteMoneyFormatter::formatear((string) $caja->monto_inicial),
            'monto_contado' => $montoContado ?? (string) ($caja->monto_contado ?? '0.00'),
            'diferencia' => $diferencia ?? (string) ($caja->diferencia ?? '0.00'),
            'pagos' => $pagos->map(static fn (Pago $pago): array => [
                'numero' => $pago->sucursal_codigo_snapshot.'-'.$pago->numero_correlativo,
                'fecha' => $pago->fecha_pago->toDateString(),
                'medio' => (string) $pago->medio_pago,
                'monto' => (string) $pago->monto,
                'estado' => $pago->estado->value,
                'referencia' => $pago->referencia_pago,
                'anulacion_id' => $pago->getAttribute('anulacion_id') === null ? null : (int) $pago->getAttribute('anulacion_id'),
                'fecha_imputacion' => $pago->getAttribute('anulacion_fecha_imputacion'),
                'es_ajuste' => (bool) $pago->getAttribute('anulacion_es_ajuste'),
            ])->values()->all(),
            'ajustes_anulacion' => ($anulaciones ?? collect())
                ->filter(static fn (PagoAnulacion $anulacion): bool => $anulacion->es_ajuste && $anulacion->pago !== null)
                ->map(static fn (PagoAnulacion $anulacion): array => [
                    'numero' => $anulacion->pago->sucursal_codigo_snapshot.'-'.$anulacion->pago->numero_correlativo,
                    'fecha_pago' => $anulacion->pago->fecha_pago->toDateString(),
                    'medio' => (string) $anulacion->pago->medio_pago,
                    'monto' => (string) $anulacion->pago->monto,
                    'motivo_codigo' => $anulacion->motivo_codigo_snapshot,
                    'motivo' => $anulacion->motivo_nombre_snapshot,
                    'usuario' => $anulacion->usuario_nombre_snapshot,
                    'anulado_en' => $anulacion->anulado_en?->toIso8601String(),
                    'fecha_imputacion' => $anulacion->fecha_imputacion->toDateString(),
                ])
                ->values()
                ->all(),
            'gastos' => $gastos->map(fn (CajaGasto $gasto): array => [
                'motivo_codigo' => $gasto->motivo_codigo,
                'motivo' => $gasto->motivo,
                'monto' => (string) $gasto->monto,
                'comprobante' => $gasto->comprobante,
                'sin_respaldo' => $gasto->comprobante === null || trim((string) $gasto->comprobante) === '',
                'estado' => $gasto->estado->value,
                'usuario' => $this->nombreUsuario((int) $gasto->usuario_id),
                'anulado_en' => $gasto->anulado_en?->toIso8601String(),
                'motivo_anulacion' => $gasto->motivo_anulacion,
            ])->values()->all(),
            'totales' => $totales->toArray(),
            'apertura' => [
                'usuario' => $this->nombreUsuario((int) $caja->abierta_por),
                'fecha' => $caja->abierta_en !== null
                    ? ComprobanteDateFormatter::fechaHora($caja->abierta_en, $zona)
                    : null,
            ],
            'reapertura' => $reapertura,
            'cierre' => [
                'usuario' => $this->users->nombre((int) $actor->id),
                'fecha' => ComprobanteDateFormatter::fechaHora($cerradoEn, $zona),
                'observaciones' => $caja->observaciones,
            ],
            'leyenda_no_factura' => $config['leyenda'],
            'moneda' => [
                'codigo' => $config['moneda'],
                'simbolo' => $config['moneda_simbolo'],
            ],
        ];
    }

    private function nombreUsuario(int $usuarioId): string
    {
        try {
            return $this->users->nombre($usuarioId);
        } catch (\Throwable) {
            return 'Usuario #'.$usuarioId;
        }
    }
}
