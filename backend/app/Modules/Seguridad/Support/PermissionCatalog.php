<?php

namespace App\Modules\Seguridad\Support;

use App\Modules\Organizacion\Support\BranchPermission;

/**
 * Catálogo de presentación de permisos (02/RF-R02, 02/RF-R03).
 *
 * El módulo se deriva del prefijo `entidad.accion`. No decide permisos:
 * solo agrupa y etiqueta para la grilla de la UI.
 */
final class PermissionCatalog
{
    private const MODULE_LABELS = [
        'sucursal' => 'Sucursales',
        'catalogo' => 'Catálogos de salas',
        'tipo_sala' => 'Tipos de sala',
        'turno' => 'Turnos',
        'sala' => 'Salas',
        'ambiente' => 'Ambientes',
        'areas' => 'Áreas',
        'servicios' => 'Servicios',
        'tarifas' => 'Tarifas',
        'categorias' => 'Categorías de tarifa',
        'tipos_diagnostico' => 'Tipos de diagnóstico',
        'atencion' => 'Atenciones',
        'vigencia' => 'Vigencias y renovaciones',
        'estado' => 'Estados de paciente e inscripción',
        'parametro' => 'Configuración',
        'usuario' => 'Usuarios',
        'rol' => 'Roles',
        'matriz' => 'Matriz de permisos',
        'bitacora' => 'Bitácora',
        'paciente' => 'Pacientes',
        'tutor' => 'Tutores',
        'inscripcion' => 'Inscripciones',
        'pago' => 'Pagos',
        'caja' => 'Caja',
        'reporte' => 'Reportes',
        'inventario' => 'Inventario general',
        'inventario_categoria' => 'Categorías de inventario',
        'material' => 'Materiales didácticos',
        'material_categoria' => 'Categorías de materiales',
        'venta' => 'Ventas de materiales',
        'clinico' => 'Clínico',
    ];

    private const MODULE_ORDER = [
        'sucursal' => 10,
        'catalogo' => 20,
        'tipo_sala' => 21,
        'turno' => 22,
        'sala' => 23,
        'ambiente' => 24,
        'areas' => 25,
        'servicios' => 26,
        'tarifas' => 27,
        'categorias' => 28,
        'tipos_diagnostico' => 29,
        'atencion' => 31,
        'vigencia' => 32,
        'estado' => 33,
        'parametro' => 30,
        'usuario' => 40,
        'rol' => 41,
        'matriz' => 42,
        'bitacora' => 43,
        'reporte' => 50,
        'inventario' => 60,
        'inventario_categoria' => 61,
        'material' => 62,
        'material_categoria' => 63,
        'venta' => 64,
    ];

    private const ACTION_LABELS = [
        'ver' => 'Ver',
        'ver_semanal' => 'Ver semanal',
        'ver_rango' => 'Ver por rango',
        'ver_consolidado' => 'Ver consolidado',
        'alertas_ver' => 'Ver alertas de próximo pago',
        'alertas_atender' => 'Marcar alertas como atendidas',
        'alertas_revertir' => 'Revertir atenciones de alertas',
        'alertas_exportar' => 'Exportar alertas de próximo pago',
        'alertas_configurar' => 'Configurar alertas de próximo pago',
        'vencimientos_ver' => 'Ver reporte de vencimientos',
        'vencimientos_exportar' => 'Exportar reporte de vencimientos',
        'analitica_ver' => 'Ver reportes analíticos',
        'analitica_exportar' => 'Exportar reportes analíticos',
        'crear' => 'Crear',
        'editar' => 'Editar',
        'editar_contacto' => 'Editar contacto',
        'editar_estructura' => 'Editar estructura',
        'editar_datos' => 'Editar datos',
        'cambiar_estado' => 'Cambiar estado',
        'anular' => 'Anular',
        'administrar' => 'Administrar',
        'registrar_conteo' => 'Registrar conteo',
        'dar_baja' => 'Dar de baja',
        'cambiar_precio' => 'Cambiar precio',
        'ajustar_stock' => 'Ajustar stock',
        'ver_operativos' => 'Ver operativos',
        'restaurar' => 'Restaurar',
        'exportar' => 'Exportar',
        'alcance_global' => 'Alcance global',
        'resetear_password' => 'Resetear contraseña',
        'desbloquear' => 'Desbloquear',
        'cerrar_sesiones' => 'Cerrar sesiones',
        'editar_permisos' => 'Editar permisos',
        'pausar' => 'Pausar',
        'reactivar' => 'Reactivar',
        'retirar' => 'Retirar',
        'reportes' => 'Reportes',
    ];

    private const ACTION_ORDER = [
        'ver' => 10,
        'ver_semanal' => 11,
        'ver_rango' => 12,
        'ver_consolidado' => 13,
        'alertas_ver' => 14,
        'alertas_atender' => 15,
        'alertas_revertir' => 16,
        'alertas_exportar' => 17,
        'alertas_configurar' => 18,
        'vencimientos_ver' => 19,
        'vencimientos_exportar' => 20,
        'analitica_ver' => 21,
        'analitica_exportar' => 22,
        'crear' => 23,
        'editar' => 30,
        'editar_contacto' => 31,
        'editar_estructura' => 32,
        'editar_datos' => 33,
        'cambiar_estado' => 40,
        'anular' => 45,
        'administrar' => 50,
        'registrar_conteo' => 51,
        'dar_baja' => 52,
        'cambiar_precio' => 53,
        'ajustar_stock' => 54,
        'ver_operativos' => 60,
        'restaurar' => 70,
        'exportar' => 80,
        'alcance_global' => 90,
        'resetear_password' => 100,
        'desbloquear' => 110,
        'cerrar_sesiones' => 120,
        'editar_permisos' => 130,
        'pausar' => 140,
        'reactivar' => 141,
        'retirar' => 142,
        'reportes' => 143,
    ];

    public static function moduleKey(string $permissionName): string
    {
        return explode('.', $permissionName, 2)[0];
    }

    public static function actionKey(string $permissionName): string
    {
        $parts = explode('.', $permissionName, 2);

        return $parts[1] ?? $permissionName;
    }

    public static function moduleLabel(string $module): string
    {
        return self::MODULE_LABELS[$module] ?? ucfirst($module);
    }

    public static function moduleOrder(string $module): int
    {
        return self::MODULE_ORDER[$module] ?? 500;
    }

    public static function actionLabel(string $action): string
    {
        return self::ACTION_LABELS[$action] ?? ucfirst(str_replace('_', ' ', $action));
    }

    public static function actionOrder(string $action): int
    {
        return self::ACTION_ORDER[$action] ?? 500;
    }

    /**
     * @param  list<string>  $permissionNames
     * @return list<string>
     */
    public static function critical(): array
    {
        return array_values(array_unique([
            ...SecurityPermission::critical(),
            BranchPermission::GLOBAL_SCOPE,
        ]));
    }
}
