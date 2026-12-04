<?php

namespace Database\Seeders;

use App\Modules\Inventario\Support\InventarioModule;
use App\Modules\Seguridad\Models\AccionAuditada;
use Illuminate\Database\Seeder;

/**
 * Acciones auditadas del módulo 10.1 (10.1/RF-013).
 */
final class InventarioAccionAuditadaSeeder extends Seeder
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
                'entidad' => InventarioModule::ENTITY_ARTICULO,
                'accion' => 'CREAR',
                'critico' => false,
                'descripcion' => 'Alta de artículo de inventario',
            ],
            [
                'entidad' => InventarioModule::ENTITY_ARTICULO,
                'accion' => 'ACTUALIZAR',
                'critico' => false,
                'descripcion' => 'Edición de artículo de inventario',
            ],
            [
                'entidad' => InventarioModule::ENTITY_ARTICULO,
                'accion' => 'REGISTRAR_CONTEO',
                'critico' => false,
                'descripcion' => 'Registro de conteo de inventario',
            ],
            [
                'entidad' => InventarioModule::ENTITY_ARTICULO,
                'accion' => 'BAJA',
                'critico' => true,
                'descripcion' => 'Baja de artículo de inventario',
            ],
            [
                'entidad' => InventarioModule::ENTITY_CATEGORIA,
                'accion' => 'CREAR',
                'critico' => false,
                'descripcion' => 'Alta de categoría de inventario',
            ],
            [
                'entidad' => InventarioModule::ENTITY_CATEGORIA,
                'accion' => 'ACTUALIZAR',
                'critico' => false,
                'descripcion' => 'Edición de categoría de inventario',
            ],
            [
                'entidad' => InventarioModule::ENTITY_CATEGORIA,
                'accion' => 'ACTIVAR',
                'critico' => false,
                'descripcion' => 'Activación de categoría de inventario',
            ],
            [
                'entidad' => InventarioModule::ENTITY_CATEGORIA,
                'accion' => 'DESACTIVAR',
                'critico' => false,
                'descripcion' => 'Desactivación de categoría de inventario',
            ],
        ];
    }
}
