<?php

namespace App\Modules\Pagos\Http\Controllers\Comprobantes;

use App\Models\User;
use App\Modules\Pagos\Actions\Comprobantes\RejectComprobanteDeletionAction;
use App\Modules\Pagos\Http\Requests\Comprobantes\IndexComprobanteRequest;
use App\Modules\Pagos\Models\Comprobante;
use App\Modules\Pagos\Queries\Comprobantes\GetComprobanteQuery;
use App\Modules\Pagos\Queries\Comprobantes\ListComprobantesQuery;
use App\Modules\Pagos\Support\Comprobantes\ComprobanteAbilities;
use App\Modules\Pagos\Support\Comprobantes\ComprobantePresenter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * [08.02] Listado y detalle de comprobantes (RF-008, RF-009, RF-012).
 */
final class ComprobanteController
{
    public function index(IndexComprobanteRequest $request, ListComprobantesQuery $query): JsonResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $data = $request->validated();

        $paginador = $query(
            $data,
            $actor,
            (int) ($data['page'] ?? 1),
            (int) ($data['per_page'] ?? 20),
            (string) ($data['sort'] ?? 'fecha_emision'),
            (string) ($data['direction'] ?? 'desc'),
        );

        return response()->json([
            'data' => collect($paginador->items())
                ->map(fn (Comprobante $comprobante): array => ComprobantePresenter::resumen(
                    $comprobante,
                    $this->originalEntregado($comprobante),
                    $this->reimpresiones($comprobante),
                ))
                ->values(),
            'links' => [
                'first' => $paginador->url(1),
                'last' => $paginador->url($paginador->lastPage()),
                'prev' => $paginador->previousPageUrl(),
                'next' => $paginador->nextPageUrl(),
            ],
            'meta' => [
                'current_page' => $paginador->currentPage(),
                'last_page' => $paginador->lastPage(),
                'per_page' => $paginador->perPage(),
                'total' => $paginador->total(),
                'from' => $paginador->firstItem(),
                'to' => $paginador->lastItem(),
            ],
            'can' => ComprobanteAbilities::for($actor),
        ])->withHeaders(['Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0']);
    }

    public function show(int $id, Request $request, GetComprobanteQuery $query): JsonResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $comprobante = $query($id, $actor);

        return response()->json([
            'data' => ComprobantePresenter::detalle(
                $comprobante,
                $this->originalEntregado($comprobante),
                $this->reimpresiones($comprobante),
            ),
            'can' => ComprobanteAbilities::for($actor),
        ])->withHeaders(['Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0']);
    }

    public function destroy(int $id, RejectComprobanteDeletionAction $action): never
    {
        $action($id);
    }

    private function originalEntregado(Comprobante $comprobante): bool
    {
        return $comprobante->entregas->contains(
            static fn ($entrega): bool => $entrega->tipo->value === 'original',
        );
    }

    private function reimpresiones(Comprobante $comprobante): int
    {
        return $comprobante->entregas
            ->filter(static fn ($entrega): bool => $entrega->tipo->value === 'reimpresion')
            ->count();
    }
}
