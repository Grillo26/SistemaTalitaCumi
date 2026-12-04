<?php

namespace Database\Seeders;

use App\Modules\Inventario\Support\InventarioModule;
use App\Modules\Seguridad\Models\AccionAuditada;
use Illuminate\Database\Seeder;

/**
 * Acciones auditadas del módulo 10.2 (10.2/RF-013).
 */
final class MaterialesAccionAuditadaSeeder extends Seeder
{
    public function run(): void
    {
        foreach ($this->catalog() as $item) {
            AccionAuditada::query()->firstOrCreate(
                [
                    'modulo' => InventarioModule::AUDIT_MODULE,
                    'entidad' => $item['entidad'],
                    'accion' => $item['accion'],
                ],
                [
                    'critico' => $item['critico'],
                    'activo' => true,
                    'descripcion' => $item['descripcion'],
                ],
            );
        }
    }

    /**
     * @return list<array{entidad: string, accion: string, critico: bool, descripcion: string}>
     */
    private function catalog(): array
    {
        return [
            [
                'entidad' => InventarioModule::ENTITY_MATERIAL,
                'accion' => 'CREAR',
                'critico' => false,
                'descripcion' => 'Alta de material didáctico',
            ],
            [
                'entidad' => InventarioModule::ENTITY_MATERIAL,
                'accion' => 'ACTUALIZAR',
                'critico' => false,
                'descripcion' => 'Edición de material didáctico',
            ],
            [
                'entidad' => InventarioModule::ENTITY_MATERIAL,
                'accion' => 'CAMBIAR_PRECIO',
                'critico' => false,
                'descripcion' => 'Cambio de precio de material didáctico',
            ],
            [
                'entidad' => InventarioModule::ENTITY_MATERIAL,
                'accion' => 'ACTIVAR',
                'critico' => false,
                'descripcion' => 'Activación de material didáctico',
            ],
            [
                'entidad' => InventarioModule::ENTITY_MATERIAL,
                'accion' => 'DESACTIVAR',
                'critico' => false,
                'descripcion' => 'Inactivación de material didáctico',
            ],
            [
                'entidad' => InventarioModule::ENTITY_MATERIAL,
                'accion' => 'AJUSTAR_STOCK',
                'critico' => false,
                'descripcion' => 'Ajuste manual de stock de material didáctico',
            ],
            [
                'entidad' => InventarioModule::ENTITY_MATERIAL_CATEGORIA,
                'accion' => 'CREAR',
                'critico' => false,
                'descripcion' => 'Alta de categoría de materiales',
            ],
            [
                'entidad' => InventarioModule::ENTITY_MATERIAL_CATEGORIA,
                'accion' => 'ACTUALIZAR',
                'critico' => false,
                'descripcion' => 'Edición de categoría de materiales',
            ],
            [
                'entidad' => InventarioModule::ENTITY_MATERIAL_CATEGORIA,
                'accion' => 'ACTIVAR',
                'critico' => false,
                'descripcion' => 'Activación de categoría de materiales',
            ],
            [
                'entidad' => InventarioModule::ENTITY_MATERIAL_CATEGORIA,
                'accion' => 'DESACTIVAR',
                'critico' => false,
                'descripcion' => 'Desactivación de categoría de materiales',
            ],
        ];
    }
}
