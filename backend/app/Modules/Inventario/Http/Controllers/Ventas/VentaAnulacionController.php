<?php

namespace App\Modules\Inventario\Http\Controllers\Ventas;

use App\Models\User;
use App\Modules\Inventario\Actions\Ventas\AnularVentaMaterialAction;
use App\Modules\Inventario\Http\Requests\Ventas\StoreVentaAnulacionRequest;
use App\Modules\Inventario\Http\Resources\Ventas\VentaMaterialResource;
use App\Modules\Inventario\Queries\Ventas\GetVentaAnulacionPreviewQuery;
use App\Modules\Inventario\Support\VentaAbilities;
use App\Modules\Organizacion\Support\BranchPermission;
use App\Modules\Pagos\Support\Anulaciones\AnulacionPresenter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Anulación de ventas de materiales (10.3/RF-009, CU-02).
 *
 * Reutiliza la vista previa de efecto y la Action de anulación de 8.4.
 */
final class VentaAnulacionController
{
    public function show(
        int $id,
        Request $request,
        GetVentaAnulacionPreviewQuery $query,
    ): JsonResponse {
        /** @var User $user */
        $user = $request->user();
        $data = $query($id, $user, $user->can(BranchPermission::GLOBAL_SCOPE));
        $efecto = $data['efecto'];

        return response()->json([
            'data' => [
                'venta' => (new VentaMaterialResource($data['venta']))->resolve($request),
                'pago' => $data['pago'] === null
                    ? null
                    : AnulacionPresenter::pagoResumen($data['pago']),
                'efecto' => $efecto?->toArray(),
                'efecto_hash' => $efecto?->hash,
                'motivos' => $data['motivos']
                    ->map(static fn ($motivo): array => AnulacionPresenter::motivo($motivo))
                    ->values(),
                'puede_anular' => (bool) $data['puede_anular'],
                'ya_anulada' => (bool) $data['ya_anulada'],
                'sin_pago' => (bool) $data['sin_pago'],
            ],
            'can' => VentaAbilities::for($user),
        ]);
    }

    public function store(
        int $id,
        StoreVentaAnulacionRequest $request,
        AnularVentaMaterialAction $action,
    ): JsonResponse {
        /** @var User $user */
        $user = $request->user();

        $data = $action(
            $id,
            $request->validated(),
            $user,
            $user->can(BranchPermission::GLOBAL_SCOPE),
            $request->ip(),
        );

        $resultado = $data['resultado'];

        return response()->json([
            'data' => [
                'venta' => (new VentaMaterialResource($data['venta']))->resolve($request),
                'pago' => AnulacionPresenter::pagoResumen($resultado->pago),
                'anulacion' => AnulacionPresenter::fila($resultado->anulacion),
                'comprobante_anulacion' => AnulacionPresenter::comprobante($resultado->comprobante),
                'efecto' => $resultado->efecto->toArray(),
            ],
            'can' => VentaAbilities::for($user),
        ], 201);
    }
}
