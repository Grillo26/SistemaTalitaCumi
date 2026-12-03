<?php

namespace App\Modules\Pagos\Actions\Comprobantes;

use App\Models\User;
use App\Modules\Organizacion\Contracts\UserBranchAccessContract;
use App\Modules\Pagos\Contracts\Comprobantes\ComprobanteRendererContract;
use App\Modules\Pagos\Contracts\Comprobantes\ComprobanteViewModelFactory;
use App\Modules\Pagos\Enums\ComprobanteMarca;
use App\Modules\Pagos\Enums\PapelComprobante;
use App\Modules\Pagos\Enums\TipoEntregaComprobante;
use App\Modules\Pagos\Exceptions\Comprobantes\ComprobanteNotFoundException;
use App\Modules\Pagos\Exceptions\Comprobantes\ComprobanteYaEntregadoException;
use App\Modules\Pagos\Models\Comprobante;
use App\Modules\Pagos\Models\ComprobanteEntrega;
use App\Modules\Pagos\Support\Comprobantes\ComprobanteFilename;
use App\Modules\Pagos\Support\Comprobantes\ComprobanteSettings;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

/**
 * [08.02] Primera entrega del comprobante original (RF-005).
 *
 * Si el original ya fue entregado responde 409; las siguientes entregas son
 * reimpresiones auditadas.
 */
final class EntregarComprobanteOriginalAction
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

        if (ComprobanteEntrega::query()
            ->where('comprobante_id', $comprobante->id)
            ->where('tipo', TipoEntregaComprobante::ORIGINAL->value)
            ->exists()) {
            throw new ComprobanteYaEntregadoException;
        }

        $zona = $this->settings->zonaHoraria();
        $viewModel = $this->viewModels->make(
            comprobante: $comprobante,
            marca: ComprobanteMarca::ORIGINAL,
            papel: $papel,
            anulado: $comprobante->pago?->estado->value === 'anulado',
            reimpresionEn: null,
            zona: $zona,
        );

        $pdf = $this->renderer->render($viewModel);

        try {
            DB::transaction(function () use ($comprobante, $actor, $ip): void {
                ComprobanteEntrega::query()->create([
                    'comprobante_id' => $comprobante->id,
                    'tipo' => TipoEntregaComprobante::ORIGINAL->value,
                    'usuario_id' => $actor->id,
                    'entregado_en' => now(),
                    'ip' => $ip,
                ]);
            });
        } catch (QueryException $exception) {
            if ($this->esConflictoUnico($exception)) {
                throw new ComprobanteYaEntregadoException;
            }

            throw $exception;
        }

        return ['pdf' => $pdf, 'filename' => ComprobanteFilename::para($comprobante)];
    }

    private function esConflictoUnico(QueryException $exception): bool
    {
        return $exception->getCode() === '23505'
            || str_contains(mb_strtolower($exception->getMessage()), 'unique');
    }
}
