<?php

namespace App\Modules\Pagos\Actions\Caja;

use App\Models\User;
use App\Modules\Organizacion\Contracts\UserBranchAccessContract;
use App\Modules\Pagos\Contracts\Caja\ActaCajaRendererContract;
use App\Modules\Pagos\Contracts\Caja\ActaCajaViewModel;
use App\Modules\Pagos\Enums\TipoEntregaActa;
use App\Modules\Pagos\Exceptions\Caja\ActaCajaYaEntregadaException;
use App\Modules\Pagos\Exceptions\Caja\CajaCierreNotFoundException;
use App\Modules\Pagos\Models\CajaCierre;
use App\Modules\Pagos\Models\CajaCierreEntrega;
use App\Modules\Pagos\Support\Caja\CajaActaFilename;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

/**
 * [08.03/RF-009, RF-013, CA-006]
 *
 * Primera entrega del acta original. Si ya fue entregada responde 409 y el
 * cliente debe pedir la reimpresión. El PDF se genera bajo demanda.
 */
final class EntregarActaCajaAction
{
    public function __construct(
        private readonly ActaCajaRendererContract $renderer,
        private readonly UserBranchAccessContract $access,
    ) {}

    /**
     * @return array{pdf: string, filename: string}
     */
    public function __invoke(CajaCierre $cierre, User $actor, ?string $ip = null): array
    {
        if (! $this->access->puedeAcceder($actor->id, (int) $cierre->sucursal_id)) {
            throw new CajaCierreNotFoundException;
        }

        if (CajaCierreEntrega::query()
            ->where('cierre_id', $cierre->id)
            ->where('tipo', TipoEntregaActa::ORIGINAL->value)
            ->exists()) {
            throw new ActaCajaYaEntregadaException;
        }

        $viewModel = new ActaCajaViewModel(
            contenido: (array) $cierre->contenido,
            marca: TipoEntregaActa::ORIGINAL,
            fechaReimpresion: null,
            reemplazado: $cierre->estaReemplazado(),
        );

        $pdf = $this->renderer->render($viewModel);

        try {
            DB::transaction(function () use ($cierre, $actor, $ip): void {
                CajaCierreEntrega::query()->create([
                    'cierre_id' => $cierre->id,
                    'tipo' => TipoEntregaActa::ORIGINAL->value,
                    'usuario_id' => $actor->id,
                    'entregado_en' => now(),
                    'ip' => $ip,
                ]);
            });
        } catch (QueryException $exception) {
            if ($this->esConflictoUnico($exception)) {
                throw new ActaCajaYaEntregadaException;
            }

            throw $exception;
        }

        return ['pdf' => $pdf, 'filename' => CajaActaFilename::para($cierre)];
    }

    private function esConflictoUnico(QueryException $exception): bool
    {
        return $exception->getCode() === '23505'
            || str_contains(mb_strtolower($exception->getMessage()), 'unique');
    }
}
