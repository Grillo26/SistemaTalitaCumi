<?php

namespace App\Modules\Pagos\Actions\Caja;

use App\Models\User;
use App\Modules\Organizacion\Contracts\UserBranchAccessContract;
use App\Modules\Pagos\Contracts\Caja\ActaCajaRendererContract;
use App\Modules\Pagos\Contracts\Caja\ActaCajaViewModel;
use App\Modules\Pagos\Enums\TipoEntregaActa;
use App\Modules\Pagos\Events\Caja\CajaActaReimpresa;
use App\Modules\Pagos\Exceptions\Caja\CajaCierreNotFoundException;
use App\Modules\Pagos\Models\CajaCierre;
use App\Modules\Pagos\Models\CajaCierreEntrega;
use App\Modules\Pagos\Support\Caja\CajaActaFilename;
use App\Modules\Pagos\Support\Caja\CajaSettings;
use App\Modules\Pagos\Support\Comprobantes\ComprobanteDateFormatter;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * [08.03/RF-013]
 *
 * Reimpresión marcada, auditada y fail-closed. Usa el snapshot del cierre, no
 * datos vivos, y nunca incluye datos de pacientes.
 */
final class ReimprimirActaCajaAction
{
    public function __construct(
        private readonly ActaCajaRendererContract $renderer,
        private readonly CajaSettings $settings,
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

        $zona = $this->settings->zonaHoraria();
        $ahora = CarbonImmutable::now($zona);

        $viewModel = new ActaCajaViewModel(
            contenido: (array) $cierre->contenido,
            marca: TipoEntregaActa::REIMPRESION,
            fechaReimpresion: ComprobanteDateFormatter::fechaHora($ahora, $zona),
            reemplazado: $cierre->estaReemplazado(),
        );

        $pdf = $this->renderer->render($viewModel);

        DB::transaction(function () use ($cierre, $actor, $ip, $ahora): void {
            CajaCierreEntrega::query()->create([
                'cierre_id' => $cierre->id,
                'tipo' => TipoEntregaActa::REIMPRESION->value,
                'usuario_id' => $actor->id,
                'entregado_en' => $ahora,
                'ip' => $ip,
            ]);

            event(new CajaActaReimpresa(
                cierreId: (int) $cierre->id,
                sucursalId: (int) $cierre->sucursal_id,
                version: (int) $cierre->version,
                actorId: (int) $actor->id,
                ip: $ip,
            ));
        });

        return ['pdf' => $pdf, 'filename' => CajaActaFilename::para($cierre)];
    }
}
