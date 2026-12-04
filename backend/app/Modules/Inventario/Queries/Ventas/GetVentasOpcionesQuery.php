<?php

namespace App\Modules\Inventario\Queries\Ventas;

use App\Modules\Inventario\Enums\EstadoVentaMaterial;
use App\Modules\Inventario\Models\MaterialDidactico;
use App\Modules\Inventario\Models\VentaMaterial;
use App\Modules\Inventario\Models\VentaMaterialDetalle;
use App\Modules\Organizacion\Contracts\BranchDirectoryContract;
use App\Modules\Organizacion\Contracts\UserBranchAccessContract;
use App\Modules\Organizacion\Exceptions\BranchNotFoundException;
use App\Modules\Pacientes\Models\Paciente;
use App\Modules\Pagos\Models\MotivoAnulacion;

/**
 * Opciones de los formularios y filtros de ventas (10.3/RF-007, RF-016).
 */
final class GetVentasOpcionesQuery
{
    public function __construct(
        private readonly UserBranchAccessContract $access,
        private readonly BranchDirectoryContract $branches,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function __invoke(int $actorId): array
    {
        $sucursales = [];

        foreach ($this->access->accesibles($actorId) as $sucursalId) {
            try {
                $branch = $this->branches->datosComprobante($sucursalId);
                $sucursales[] = [
                    'id' => $branch->id,
                    'codigo' => $branch->codigo,
                    'nombre' => $branch->nombre,
                ];
            } catch (BranchNotFoundException) {
                // El alcance es fail-closed; una sucursal desaparecida se omite.
            }
        }

        return [
            'sucursales' => $sucursales,
            'pacientes' => $this->pacientes($sucursales),
            'materiales' => $this->materiales($sucursales),
            'medios_pago' => [
                ['codigo' => 'efectivo', 'nombre' => 'Efectivo'],
                ['codigo' => 'qr', 'nombre' => 'QR'],
            ],
            'estados' => array_map(
                static fn (EstadoVentaMaterial $estado): array => [
                    'value' => $estado->value,
                    'label' => $estado->label(),
                ],
                EstadoVentaMaterial::cases(),
            ),
            'motivos_anulacion' => MotivoAnulacion::query()
                ->activos()
                ->ordenados()
                ->get()
                ->map(static fn (MotivoAnulacion $motivo): array => [
                    'id' => (int) $motivo->id,
                    'codigo' => $motivo->codigo,
                    'nombre' => (string) $motivo->nombre,
                    'requiere_observacion' => (bool) $motivo->requiere_observacion,
                    'orden' => (int) $motivo->orden,
                ])
                ->values()
                ->all(),
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $sucursales
     * @return list<array<string, mixed>>
     */
    private function pacientes(array $sucursales): array
    {
        $ids = array_map(static fn (array $sucursal): int => (int) $sucursal['id'], $sucursales);

        if ($ids === []) {
            return [];
        }

        $pacienteIds = VentaMaterial::query()
            ->whereIn('venta_material.sucursal_id', $ids)
            ->distinct()
            ->pluck('venta_material.paciente_id')
            ->all();

        return Paciente::query()
            ->whereIn('paciente.id', $pacienteIds)
            ->orderBy('paciente.apellido_paterno')
            ->orderBy('paciente.nombre')
            ->get()
            ->map(static fn (Paciente $paciente): array => [
                'id' => (int) $paciente->id,
                'codigo' => (string) $paciente->codigo,
                'nombre' => (string) $paciente->nombre_completo,
            ])
            ->values()
            ->all();
    }

    /**
     * @param  list<array<string, mixed>>  $sucursales
     * @return list<array<string, mixed>>
     */
    private function materiales(array $sucursales): array
    {
        $ids = array_map(static fn (array $sucursal): int => (int) $sucursal['id'], $sucursales);

        if ($ids === []) {
            return [];
        }

        $materialIds = VentaMaterialDetalle::query()
            ->join('venta_material', 'venta_material.id', '=', 'venta_material_detalle.venta_material_id')
            ->whereIn('venta_material.sucursal_id', $ids)
            ->distinct()
            ->pluck('venta_material_detalle.material_id')
            ->all();

        return MaterialDidactico::query()
            ->whereIn('material_didactico.id', $materialIds)
            ->orderBy('material_didactico.nombre')
            ->get()
            ->map(static fn (MaterialDidactico $material): array => [
                'id' => (int) $material->id,
                'nombre' => (string) $material->nombre,
            ])
            ->values()
            ->all();
    }
}
