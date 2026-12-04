<?php

namespace App\Modules\Inventario\Actions\Ventas;

use App\Models\User;
use App\Modules\Inventario\Contracts\MaterialDirectoryContract;
use App\Modules\Inventario\Contracts\MaterialStockContract;
use App\Modules\Inventario\Events\VentaMaterialRegistrada;
use App\Modules\Inventario\Exceptions\VentaIdempotenciaConflictoException;
use App\Modules\Inventario\Exceptions\VentaItemsInvalidosException;
use App\Modules\Inventario\Exceptions\VentaTutorInvalidoException;
use App\Modules\Inventario\Exceptions\VentaTutorRequeridoException;
use App\Modules\Inventario\Models\VentaMaterial;
use App\Modules\Inventario\Models\VentaMaterialDetalle;
use App\Modules\Inventario\Support\MaterialBranchScope;
use App\Modules\Inventario\Support\VentaMaterialSnapshot;
use App\Modules\Organizacion\Contracts\BranchDirectoryContract;
use App\Modules\Pacientes\Contracts\PatientDirectoryContract;
use App\Modules\Pacientes\Contracts\TutorDirectoryContract;
use App\Modules\Pacientes\Contracts\TutorResumen;
use App\Modules\Pagos\Actions\RegistrarPagoAction;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

/**
 * Registrar una venta de materiales y su pago en una sola transacción
 * (10.3/RF-001 a RF-006, RF-010, RF-011, RF-016, RN-001 a RN-003).
 */
final class RegistrarVentaMaterialAction
{
    public function __construct(
        private readonly MaterialBranchScope $scope,
        private readonly BranchDirectoryContract $branches,
        private readonly PatientDirectoryContract $pacientes,
        private readonly TutorDirectoryContract $tutores,
        private readonly MaterialDirectoryContract $materiales,
        private readonly MaterialStockContract $stock,
        private readonly RegistrarPagoAction $pagos,
    ) {}

    /**
     * @param  array<string, mixed>  $attributes
     * @return array{venta: VentaMaterial, replay: bool}
     */
    public function __invoke(
        array $attributes,
        User $actor,
        bool $hasGlobalScope,
        ?string $ip,
    ): array {
        $sucursalId = (int) $attributes['sucursal_id'];
        $this->scope->assertAcceso($actor->id, $sucursalId, $hasGlobalScope);
        $this->branches->asegurarActiva($sucursalId);

        $pacienteId = (int) $attributes['paciente_id'];
        $paciente = $this->pacientes->resumen($pacienteId);
        $tutor = $this->resolverTutor($pacienteId, $attributes['tutor_id'] ?? null);

        $comprador = $this->nullableString($attributes['comprador_nombre'] ?? null);
        $medioPago = (string) $attributes['medio_pago'];
        $referencia = $this->nullableString($attributes['referencia_pago'] ?? null);
        $clave = trim((string) $attributes['clave_idempotencia']);
        $items = $this->normalizarItems($attributes['items'] ?? [], $sucursalId);

        $total = '0.00';
        foreach ($items as $item) {
            $total = bcadd($total, $item['subtotal'], 2);
        }

        $hash = $this->hashSolicitud(
            sucursalId: $sucursalId,
            pacienteId: $pacienteId,
            tutorId: $tutor->id,
            comprador: $comprador,
            medioPago: $medioPago,
            referencia: $referencia,
            items: $items,
        );

        $previa = $this->buscarPrevia($actor->id, $clave, $hash);

        if ($previa !== null) {
            return ['venta' => $previa, 'replay' => true];
        }

        try {
            return DB::transaction(function () use (
                $sucursalId,
                $paciente,
                $tutor,
                $comprador,
                $medioPago,
                $referencia,
                $clave,
                $hash,
                $items,
                $total,
                $actor,
                $ip,
            ): array {
                $venta = VentaMaterial::query()->create([
                    'sucursal_id' => $sucursalId,
                    'paciente_id' => $paciente->id,
                    'tutor_id' => $tutor->id,
                    'comprador_nombre' => $comprador,
                    'total' => $total,
                    'estado' => 'pagada',
                    'fecha_venta' => now()->toDateString(),
                    'clave_idempotencia' => $clave,
                    'hash_solicitud' => $hash,
                    'usuario_id' => $actor->id,
                ]);

                foreach ($items as $item) {
                    VentaMaterialDetalle::query()->create([
                        'venta_material_id' => $venta->id,
                        'material_id' => $item['material_id'],
                        'nombre_snapshot' => $item['nombre'],
                        'precio_unitario' => $item['precio'],
                        'cantidad' => $item['cantidad'],
                        'subtotal' => $item['subtotal'],
                    ]);

                    $this->stock->descontar(
                        materialId: $item['material_id'],
                        sucursalId: $sucursalId,
                        cantidad: $item['cantidad'],
                        usuarioId: $actor->id,
                        referenciaTipo: 'venta_material',
                        referenciaId: (int) $venta->id,
                    );
                }

                $resultadoPago = ($this->pagos)([
                    'tipo_entidad' => 'venta_material',
                    'entidad_id' => $venta->id,
                    'fecha_pago' => now()->toDateString(),
                    'tutor_id' => $tutor->id,
                    'clave_idempotencia' => 'venta-material-'.$venta->id,
                    'lineas' => [[
                        'medio_pago' => $medioPago,
                        'monto' => $total,
                        'referencia' => $referencia,
                    ]],
                ], $actor, $ip);

                $venta->grupo_pago_id = $resultadoPago->grupoPagoId;
                $venta->save();

                $venta->load(['detalles', 'paciente', 'tutor', 'sucursal', 'pagos']);

                $pago = $resultadoPago->pagos->first();

                event(new VentaMaterialRegistrada(
                    ventaId: (int) $venta->id,
                    snapshot: [
                        'venta' => VentaMaterialSnapshot::venta($venta),
                        'items' => $venta->detalles
                            ->map(static fn (VentaMaterialDetalle $detalle): array => VentaMaterialSnapshot::detalle($detalle))
                            ->values()
                            ->all(),
                    ],
                    pago: $pago === null ? [] : VentaMaterialSnapshot::pago($pago),
                    actorId: $actor->id,
                    ip: $ip,
                ));

                return ['venta' => $venta->fresh([
                    'detalles',
                    'paciente',
                    'tutor',
                    'sucursal',
                    'pagos',
                ]), 'replay' => false];
            });
        } catch (QueryException $exception) {
            if (! str_contains($exception->getMessage(), 'venta_material_idempotencia_uk')) {
                throw $exception;
            }

            $previa = $this->buscarPrevia($actor->id, $clave, $hash);

            if ($previa !== null) {
                return ['venta' => $previa, 'replay' => true];
            }

            throw new VentaIdempotenciaConflictoException;
        }
    }

    private function resolverTutor(int $pacienteId, mixed $tutorIdSolicitado): TutorResumen
    {
        $tutores = $this->tutores->tutoresDePaciente($pacienteId);

        if ($tutorIdSolicitado !== null && $tutorIdSolicitado !== '') {
            foreach ($tutores as $tutor) {
                if ($tutor->id === (int) $tutorIdSolicitado && $tutor->activo) {
                    return $tutor;
                }
            }

            throw new VentaTutorInvalidoException;
        }

        $principal = $this->tutores->tutorPrincipal($pacienteId);

        if ($principal === null) {
            throw new VentaTutorRequeridoException;
        }

        return $principal;
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     * @return list<array{material_id:int, nombre:string, precio:string, cantidad:int, subtotal:string}>
     */
    private function normalizarItems(array $items, int $sucursalId): array
    {
        if (count($items) < 1 || count($items) > 5) {
            throw new VentaItemsInvalidosException;
        }

        $resultado = [];
        $vistos = [];

        foreach ($items as $item) {
            $materialId = (int) ($item['material_id'] ?? 0);
            $cantidad = (int) ($item['cantidad'] ?? 0);

            if ($materialId <= 0 || $cantidad <= 0 || isset($vistos[$materialId])) {
                throw new VentaItemsInvalidosException;
            }

            $resumen = $this->materiales->obtenerParaVenta($materialId, $sucursalId, $cantidad);
            $vistos[$materialId] = true;

            $resultado[] = [
                'material_id' => $materialId,
                'nombre' => $resumen->nombre,
                'precio' => $resumen->precio,
                'cantidad' => $cantidad,
                'subtotal' => bcmul($resumen->precio, (string) $cantidad, 2),
            ];
        }

        usort(
            $resultado,
            static fn (array $a, array $b): int => $a['material_id'] <=> $b['material_id'],
        );

        return $resultado;
    }

    private function hashSolicitud(
        int $sucursalId,
        int $pacienteId,
        int $tutorId,
        ?string $comprador,
        string $medioPago,
        ?string $referencia,
        array $items,
    ): string {
        return hash('sha256', json_encode([
            'sucursal_id' => $sucursalId,
            'paciente_id' => $pacienteId,
            'tutor_id' => $tutorId,
            'comprador_nombre' => $comprador,
            'medio_pago' => $medioPago,
            'referencia_pago' => $referencia,
            'items' => array_map(
                static fn (array $item): array => [
                    'material_id' => $item['material_id'],
                    'cantidad' => $item['cantidad'],
                ],
                $items,
            ),
        ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
    }

    private function buscarPrevia(int $usuarioId, string $clave, string $hash): ?VentaMaterial
    {
        $previa = VentaMaterial::query()
            ->with(['detalles', 'paciente', 'tutor', 'sucursal', 'pagos'])
            ->where('usuario_id', $usuarioId)
            ->where('clave_idempotencia', $clave)
            ->first();

        if ($previa === null) {
            return null;
        }

        if (! hash_equals($previa->hash_solicitud, $hash)) {
            throw new VentaIdempotenciaConflictoException;
        }

        return $previa;
    }

    private function nullableString(mixed $value): ?string
    {
        $normalized = trim((string) $value);

        return $normalized === '' ? null : $normalized;
    }
}
