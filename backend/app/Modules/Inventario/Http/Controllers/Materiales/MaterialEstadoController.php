<?php

namespace App\Modules\Inventario\Http\Controllers\Materiales;

use App\Models\User;
use App\Modules\Inventario\Actions\Materiales\CambiarEstadoMaterialAction;
use App\Modules\Inventario\Contracts\MaterialVentasUsageContract;
use App\Modules\Inventario\Http\Requests\Materiales\ChangeMaterialStatusRequest;
use App\Modules\Inventario\Http\Resources\Materiales\MaterialResource;
use App\Modules\Inventario\Support\MaterialAbilities;
use App\Modules\Organizacion\Support\BranchPermission;
use Illuminate\Http\JsonResponse;

/**
 * Activación e inactivación de materiales (10.2/RF-007).
 */
final class MaterialEstadoController
{
    public function activate(
        int $id,
        ChangeMaterialStatusRequest $request,
        CambiarEstadoMaterialAction $action,
        MaterialVentasUsageContract $ventas,
    ): JsonResponse {
        return $this->changeStatus($id, true, $request, $action, $ventas);
    }

    public function deactivate(
        int $id,
        ChangeMaterialStatusRequest $request,
        CambiarEstadoMaterialAction $action,
        MaterialVentasUsageContract $ventas,
    ): JsonResponse {
        return $this->changeStatus($id, false, $request, $action, $ventas);
    }

    private function changeStatus(
        int $id,
        bool $target,
        ChangeMaterialStatusRequest $request,
        CambiarEstadoMaterialAction $action,
        MaterialVentasUsageContract $ventas,
    ): JsonResponse {
        /** @var User $user */
        $user = $request->user();
        $data = $request->validated();

        $material = $action(
            $id,
            $target,
            $data['motivo'] ?? null,
            (int) $data['version'],
            $user->id,
            $user->can(BranchPermission::GLOBAL_SCOPE),
            $request->ip(),
        );

        $material->setAttribute('tiene_ventas', $ventas->tieneVentas((int) $material->id));
        $material->setAttribute('ventas_count', $ventas->conteoVentas((int) $material->id));

        return response()->json([
            'data' => (new MaterialResource($material))->resolve($request),
            'can' => MaterialAbilities::for($user),
        ]);
    }
}
