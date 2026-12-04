<?php

namespace App\Modules\Inventario\Queries\Ventas;

use App\Models\User;
use App\Modules\Inventario\Exceptions\VentaMaterialNotFoundException;
use App\Modules\Inventario\Models\VentaMaterial;
use App\Modules\Inventario\Support\MaterialBranchScope;
use App\Modules\Inventario\Support\VentaPermission;
use App\Modules\Pagos\Enums\EstadoPago;
use App\Modules\Pagos\Models\MotivoAnulacion;
use App\Modules\Pagos\Models\Pago;
use App\Modules\Pagos\Queries\Anulaciones\CalcularEfectoAnulacion;
use App\Modules\Pagos\Support\Anulaciones\AnulacionSettings;

/**
 * Vista previa de la anulación de una venta (10.3/RF-009, CU-02).
 *
 * No escribe: reutiliza el cálculo de efecto de 8.4 para mostrar stock,
 * caja y saldo antes de confirmar.
 */
final class GetVentaAnulacionPreviewQuery
{
    public function __construct(
        private readonly MaterialBranchScope $scope,
        private readonly AnulacionSettings $settings,
        private readonly CalcularEfectoAnulacion $efecto,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function __invoke(int $ventaId, User $actor, bool $hasGlobalScope): array
    {
        $venta = VentaMaterial::query()
            ->with(['detalles.material', 'paciente', 'tutor', 'sucursal', 'pagos', 'anuladaPor'])
            ->find($ventaId);

        if ($venta === null) {
            throw new VentaMaterialNotFoundException($ventaId);
        }

        $this->scope->assertAcceso($actor->id, (int) $venta->sucursal_id, $hasGlobalScope);

        $pago = $venta->pagos
            ->filter(static fn (Pago $pago): bool => $pago->estado === EstadoPago::VIGENTE)
            ->sortByDesc('id')
            ->first();

        $puedeAnular = $venta->estado->value === 'pagada'
            && $pago !== null
            && $actor->can(VentaPermission::ANNUL);

        $efecto = null;
        $motivos = collect();

        if ($puedeAnular) {
            $efecto = ($this->efecto)($pago, $this->settings->hoy(), false);
            $motivos = MotivoAnulacion::query()->activos()->ordenados()->get();
        }

        return [
            'venta' => $venta,
            'pago' => $pago,
            'efecto' => $efecto,
            'motivos' => $motivos,
            'puede_anular' => $puedeAnular,
            'ya_anulada' => $venta->estado->value === 'anulada',
            'sin_pago' => $pago === null,
        ];
    }
}
