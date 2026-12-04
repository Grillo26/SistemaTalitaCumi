<?php

namespace App\Modules\Inventario\Actions\Ventas;

use App\Models\User;
use App\Modules\Inventario\Exceptions\VentaAnulacionSinPagoException;
use App\Modules\Inventario\Exceptions\VentaMaterialNotFoundException;
use App\Modules\Inventario\Exceptions\VentaYaAnuladaException;
use App\Modules\Inventario\Models\VentaMaterial;
use App\Modules\Inventario\Support\MaterialBranchScope;
use App\Modules\Pagos\Actions\Anulaciones\AnularPagoAction;
use App\Modules\Pagos\Actions\Anulaciones\AnularPagoResultado;
use App\Modules\Pagos\Enums\EstadoPago;
use App\Modules\Pagos\Models\Pago;

/**
 * Anula una venta de materiales reutilizando 8.4 (10.3/RF-009, RN-006).
 *
 * La anulación del pago dispara `VentaMaterialAnulacionContract`, que repone
 * stock y marca la venta como anulada dentro de la misma transacción.
 */
final class AnularVentaMaterialAction
{
    public function __construct(
        private readonly MaterialBranchScope $scope,
        private readonly AnularPagoAction $anularPago,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     * @return array{resultado: AnularPagoResultado, venta: VentaMaterial}
     */
    public function __invoke(
        int $ventaId,
        array $data,
        User $actor,
        bool $hasGlobalScope,
        ?string $ip = null,
    ): array {
        $venta = VentaMaterial::query()
            ->with(['pagos'])
            ->find($ventaId);

        if ($venta === null) {
            throw new VentaMaterialNotFoundException($ventaId);
        }

        $this->scope->assertAcceso($actor->id, (int) $venta->sucursal_id, $hasGlobalScope);

        if ($venta->estado->value === 'anulada') {
            throw new VentaYaAnuladaException;
        }

        $pago = $venta->pagos
            ->filter(static fn (Pago $pago): bool => $pago->estado === EstadoPago::VIGENTE)
            ->sortByDesc('id')
            ->first();

        if ($pago === null) {
            throw new VentaAnulacionSinPagoException;
        }

        $resultado = ($this->anularPago)($pago->id, $data, $actor, $ip);

        $venta = VentaMaterial::query()
            ->with(['detalles.material', 'paciente', 'tutor', 'sucursal', 'pagos', 'anuladaPor', 'usuario'])
            ->findOrFail($ventaId);

        return ['resultado' => $resultado, 'venta' => $venta];
    }
}
