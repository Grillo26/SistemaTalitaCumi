<?php

namespace App\Modules\Pagos\Http\Controllers\PlanCuotas;

use App\Models\User;
use App\Modules\Pagos\Actions\PlanCuotas\ActualizarPlanCuotasAction;
use App\Modules\Pagos\Actions\PlanCuotas\AnularPlanCuotasAction;
use App\Modules\Pagos\Actions\PlanCuotas\CrearPlanCuotasAction;
use App\Modules\Pagos\Exceptions\PlanCuotas\PlanCuotasDeleteNotAllowedException;
use App\Modules\Pagos\Http\Requests\PlanCuotas\AnularPlanCuotasRequest;
use App\Modules\Pagos\Http\Requests\PlanCuotas\IndexPlanCuotasRequest;
use App\Modules\Pagos\Http\Requests\PlanCuotas\StorePlanCuotasRequest;
use App\Modules\Pagos\Http\Requests\PlanCuotas\UpdatePlanCuotasRequest;
use App\Modules\Pagos\Queries\PlanCuotas\GetPlanCuotasOpcionesQuery;
use App\Modules\Pagos\Queries\PlanCuotas\GetPlanCuotasQuery;
use App\Modules\Pagos\Queries\PlanCuotas\ListPlanesCuotasQuery;
use App\Modules\Pagos\Support\PlanCuotas\PlanCuotasAbilities;
use App\Modules\Pagos\Support\PlanCuotas\PlanCuotasPresenter;
use App\Modules\Pagos\Support\PlanCuotas\PlanCuotasSettings;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * [08.05/RF-001, RF-008, RF-012, RF-013, RF-015] Planes de cuotas.
 */
final class PlanCuotasController
{
    public function index(
        IndexPlanCuotasRequest $request,
        ListPlanesCuotasQuery $query,
        PlanCuotasSettings $settings,
    ): JsonResponse {
        /** @var User $actor */
        $actor = $request->user();
        $data = $request->validated();
        $resultado = $query(
            $data,
            $actor,
            (int) ($data['page'] ?? 1),
            (int) ($data['per_page'] ?? 20),
            (string) ($data['sort'] ?? 'created_at'),
            (string) ($data['direction'] ?? 'desc'),
        );
        $paginador = $resultado['paginador'];
        $can = PlanCuotasAbilities::for($actor);
        $hoy = $settings->hoy();

        return response()->json([
            'data' => collect($paginador->items())
                ->map(static fn ($plan): array => PlanCuotasPresenter::fila($plan, $hoy, $can))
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
            'resumen' => $resultado['resumen'],
            'can' => $can,
        ]);
    }

    public function show(int $id, Request $request, GetPlanCuotasQuery $query): JsonResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        return response()->json($query($id, $actor));
    }

    public function store(
        StorePlanCuotasRequest $request,
        CrearPlanCuotasAction $action,
        PlanCuotasSettings $settings,
    ): JsonResponse {
        /** @var User $actor */
        $actor = $request->user();
        $plan = $action($request->validated(), $actor, $request->ip());
        $plan->load('cuotas.cuotaPagos.pago');
        $can = PlanCuotasAbilities::for($actor);

        return response()->json([
            'data' => PlanCuotasPresenter::detalle($plan, $settings->hoy(), $can),
            'can' => $can,
        ], 201);
    }

    public function update(
        int $id,
        UpdatePlanCuotasRequest $request,
        ActualizarPlanCuotasAction $action,
        PlanCuotasSettings $settings,
    ): JsonResponse {
        /** @var User $actor */
        $actor = $request->user();
        $plan = $action($id, $request->validated(), $actor, $request->ip());
        $plan->load('cuotas.cuotaPagos.pago');
        $can = PlanCuotasAbilities::for($actor);

        return response()->json([
            'data' => PlanCuotasPresenter::detalle($plan, $settings->hoy(), $can),
            'can' => $can,
        ]);
    }

    public function anular(
        int $id,
        AnularPlanCuotasRequest $request,
        AnularPlanCuotasAction $action,
        PlanCuotasSettings $settings,
    ): JsonResponse {
        /** @var User $actor */
        $actor = $request->user();
        $plan = $action($id, $request->validated(), $actor, $request->ip());
        $plan->load('cuotas.cuotaPagos.pago');
        $can = PlanCuotasAbilities::for($actor);

        return response()->json([
            'data' => PlanCuotasPresenter::detalle($plan, $settings->hoy(), $can),
            'can' => $can,
        ]);
    }

    public function destroy(int $id): never
    {
        throw new PlanCuotasDeleteNotAllowedException;
    }

    public function opciones(Request $request, GetPlanCuotasOpcionesQuery $query): JsonResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        return response()->json([
            'data' => $query($actor),
            'can' => PlanCuotasAbilities::for($actor),
        ]);
    }
}
