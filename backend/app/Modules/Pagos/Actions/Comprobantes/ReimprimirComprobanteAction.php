<?php

namespace App\Modules\Pagos\Actions\Comprobantes;

use App\Models\User;
use App\Modules\Organizacion\Contracts\UserBranchAccessContract;
use App\Modules\Pagos\Contracts\Comprobantes\ComprobanteRendererContract;
use App\Modules\Pagos\Contracts\Comprobantes\ComprobanteViewModelFactory;
use App\Modules\Pagos\Enums\ComprobanteMarca;
use App\Modules\Pagos\Enums\PapelComprobante;
use App\Modules\Pagos\Enums\TipoEntregaComprobante;
use App\Modules\Pagos\Events\Comprobantes\ComprobanteReimpreso;
use App\Modules\Pagos\Exceptions\Comprobantes\ComprobanteNotFoundException;
use App\Modules\Pagos\Models\Comprobante;
use App\Modules\Pagos\Models\ComprobanteEntrega;
use App\Modules\Pagos\Support\Comprobantes\ComprobanteFilename;
use App\Modules\Pagos\Support\Comprobantes\ComprobanteSettings;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * [08.02] Reimpresión auditada (RF-006, RF-007, RN-003).
 *
 * Genera el PDF con marca, registra la entrega y audita antes de devolverlo.
 * Si la bitácora falla, la entrega se revierte y no se entrega PDF.
 */
final class ReimprimirComprobanteAction
{
    public function __construct(
        private readonly ComprobanteRendererContract $renderer,
        private readonly ComprobanteViewModelFactory $viewModels,
        private readonly ComprobanteSettings $settings,
        private readonly UserBranchAccessContract $access,
    ) {}

    /**
     * @return array{pdf: string, filename: string}
     */
    public function __invoke(
        Comprobante $comprobante,
        User $actor,
        PapelComprobante $papel,
        ?string $ip = null,
    ): array {
        if (! $this->access->puedeAcceder($actor->id, (int) $comprobante->sucursal_id)) {
            throw new ComprobanteNotFoundException;
        }

        $comprobante->loadMissing('pago');
        $zona = $this->settings->zonaHoraria();
        $ahora = CarbonImmutable::now($zona);

        $viewModel = $this->viewModels->make(
            comprobante: $comprobante,
            marca: ComprobanteMarca::REIMPRESION,
            papel: $papel,
            anulado: $comprobante->pago?->estado->value === 'anulado',
            reimpresionEn: $ahora,
            zona: $zona,
        );

        $pdf = $this->renderer->render($viewModel);

        DB::transaction(function () use ($comprobante, $actor, $ip, $ahora): void {
            ComprobanteEntrega::query()->create([
                'comprobante_id' => $comprobante->id,
                'tipo' => TipoEntregaComprobante::REIMPRESION->value,
                'usuario_id' => $actor->id,
                'entregado_en' => $ahora,
                'ip' => $ip,
            ]);

            event(new ComprobanteReimpreso(
                comprobanteId: (int) $comprobante->id,
                pagoId: (int) $comprobante->pago_id,
                sucursalId: (int) $comprobante->sucursal_id,
                numeroVisible: (string) $comprobante->numero_visible,
                tipo: $comprobante->tipo->value,
                actorId: (int) $actor->id,
                ip: $ip,
            ));
        });

        return ['pdf' => $pdf, 'filename' => ComprobanteFilename::para($comprobante)];
    }
}
