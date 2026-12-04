<?php

namespace App\Modules\Seguridad\Support;

use App\Modules\Seguridad\Enums\AuditResult;

/**
 * Resolución de módulos, entidades y etiquetas de auditoría (02/RF-B03).
 */
final class AuditModuleResolver
{
    private const ENTITY_MODULE = [
        'sucursal' => 'organizacion',
        'tipo_sala' => 'organizacion',
        'turno_catalogo' => 'organizacion',
        'sala' => 'organizacion',
        'ambiente' => 'organizacion',
        'area' => 'catalogo_servicios',
        'servicio' => 'catalogo_servicios',
        'tipo_servicio' => 'catalogo_servicios',
        'categoria_tarifa' => 'catalogo_servicios',
        'tarifa' => 'catalogo_servicios',
        'tipo_diagnostico' => 'catalogo_servicios',
        'parametro' => 'organizacion',
        'usuario' => 'usuarios',
        'sesion' => 'autenticacion',
        'rol' => 'roles',
        'matriz_permisos' => 'roles',
        'bitacora' => 'auditoria',
        'exportacion' => 'auditoria',
        'paciente' => 'pacientes',
        'tutor' => 'pacientes',
        'ficha_ingreso' => 'pacientes',
        'informe_entrevista' => 'clinico',
        'resultado_diagnostico' => 'clinico',
        'derivacion' => 'clinico',
        'pago' => 'pagos',
        'caja' => 'pagos',
        'cuota' => 'pagos',
        'reporte_ingresos' => 'reportes',
        'alerta_proximo_pago' => 'reportes',
        'reporte_vencimientos' => 'reportes',
        'reporte_analitica' => 'reportes',
        'inventario_general' => 'inventario',
        'inventario_categoria' => 'inventario',
        'material_didactico' => 'inventario',
        'material_categoria' => 'inventario',
        'venta_material' => 'inventario',
        'inscripcion_sala' => 'inscripciones',
        'paquete_sesiones' => 'inscripciones',
        'atencion_entrevista' => 'inscripciones',
        'atencion_diagnostico' => 'inscripciones',
        'renovacion_multiple' => 'inscripciones',
        'turno' => 'agenda',
        'turno_lote_generacion' => 'agenda',
        'turno_cancelacion_masiva' => 'agenda',
        'motivo_turno' => 'agenda',
        'feriado' => 'agenda',
    ];

    private const MODULE_LABELS = [
        'organizacion' => 'Organización',
        'catalogo_servicios' => 'Catálogo de servicios',
        'usuarios' => 'Usuarios',
        'autenticacion' => 'Autenticación',
        'roles' => 'Roles y permisos',
        'auditoria' => 'Auditoría',
        'pacientes' => 'Pacientes',
        'clinico' => 'Clínico',
        'pagos' => 'Pagos y caja',
        'reportes' => 'Reportes',
        'inventario' => 'Inventario',
        'inscripciones' => 'Inscripciones',
        'agenda' => 'Agenda',
        'otros' => 'Otros',
    ];

    private const ENTITY_LABELS = [
        'sucursal' => 'Sucursal',
        'tipo_sala' => 'Tipo de sala',
        'turno_catalogo' => 'Turno operativo',
        'sala' => 'Sala',
        'ambiente' => 'Ambiente',
        'area' => 'Área',
        'servicio' => 'Servicio',
        'tipo_servicio' => 'Tipo de servicio',
        'categoria_tarifa' => 'Categoría de tarifa',
        'tarifa' => 'Tarifa',
        'tipo_diagnostico' => 'Tipo de diagnóstico',
        'parametro' => 'Parámetro',
        'usuario' => 'Usuario',
        'sesion' => 'Sesión',
        'rol' => 'Rol',
        'matriz_permisos' => 'Matriz de permisos',
        'bitacora' => 'Bitácora',
        'exportacion' => 'Exportación',
        'paciente' => 'Paciente',
        'tutor' => 'Tutor',
        'ficha_ingreso' => 'Ficha de ingreso',
        'informe_entrevista' => 'Informe de entrevista',
        'resultado_diagnostico' => 'Resultado de diagnóstico',
        'derivacion' => 'Derivación',
        'pago' => 'Pago',
        'caja' => 'Caja',
        'cuota' => 'Cuota',
        'reporte_ingresos' => 'Reporte de ingresos',
        'alerta_proximo_pago' => 'Alerta de próximo pago',
        'reporte_vencimientos' => 'Reporte de vencimientos',
        'reporte_analitica' => 'Reporte analítico',
        'inventario_general' => 'Artículo de inventario',
        'inventario_categoria' => 'Categoría de inventario',
        'material_didactico' => 'Material didáctico',
        'material_categoria' => 'Categoría de material',
        'venta_material' => 'Venta de materiales',
        'inscripcion_sala' => 'Inscripción a sala',
        'paquete_sesiones' => 'Paquete de sesiones',
        'atencion_entrevista' => 'Entrevista',
        'atencion_diagnostico' => 'Diagnóstico',
        'renovacion_multiple' => 'Renovación múltiple',
        'turno' => 'Turno',
        'turno_lote_generacion' => 'Lote de generación de turnos',
        'turno_cancelacion_masiva' => 'Lote de cancelación masiva',
        'motivo_turno' => 'Motivo de cambio de turno',
        'feriado' => 'Feriado',
    ];

    private const ACTION_LABELS = [
        'CREAR' => 'Creación',
        'EDITAR' => 'Edición',
        'ACTUALIZAR' => 'Actualización',
        'ACTIVAR' => 'Activación',
        'DESACTIVAR' => 'Desactivación',
        'RESETEAR_PASSWORD' => 'Reseteo de contraseña',
        'DESBLOQUEAR' => 'Desbloqueo',
        'BLOQUEAR' => 'Bloqueo',
        'CERRAR_SESIONES' => 'Cierre de sesiones',
        'CAMBIAR_PASSWORD' => 'Cambio de contraseña',
        'INICIAR_SESION' => 'Inicio de sesión',
        'LOGIN_FALLIDO' => 'Intento fallido',
        'CERRAR_SESION' => 'Cierre de sesión',
        'SESION_EXPIRADA' => 'Sesión expirada',
        'SESION_REEMPLAZADA' => 'Sesión reemplazada',
        'EDITAR_PERMISOS' => 'Edición de permisos',
        'CONSULTAR' => 'Consulta',
        'EXPORTAR' => 'Exportación',
        'RESTAURAR' => 'Restauración',
        'CAMBIAR_COLOR' => 'Cambio de color',
        'CERRAR_VIGENCIA' => 'Cierre de vigencia',
        'VINCULAR' => 'Vinculación',
        'RENOVAR' => 'Renovación',
        'PAUSAR' => 'Pausa',
        'REACTIVAR' => 'Reactivación',
        'RETIRAR_PACIENTE' => 'Retiro del paciente',
        'GENERAR' => 'Generación de turnos',
        'REGENERAR' => 'Regeneración de turnos',
        'ASIGNAR_PROFESIONAL' => 'Asignación de profesional',
        'CREAR_FERIADO' => 'Alta de feriado',
        'ACTUALIZAR_FERIADO' => 'Actualización de feriado',
        'DESACTIVAR_FERIADO' => 'Desactivación de feriado',
        'CANCELAR' => 'Cancelación',
        'REPROGRAMAR' => 'Reprogramación',
        'CANCELAR_MASIVO' => 'Cancelación masiva',
        'CREAR_POR_REPROGRAMACION' => 'Creado por reprogramación',
        'ASISTIO' => 'Asistió',
        'FALTO' => 'Faltó',
        'ATENDER' => 'Atención de alerta',
        'REVERTIR' => 'Reversión de atención',
        'REGISTRAR_CONTEO' => 'Registro de conteo',
        'BAJA' => 'Baja',
        'CAMBIAR_PRECIO' => 'Cambio de precio',
        'AJUSTAR_STOCK' => 'Ajuste de stock',
        'REGISTRAR' => 'Registro de venta',
        'ANULAR' => 'Anulación',
    ];

    public static function fromEntity(?string $entity): string
    {
        if ($entity === null || $entity === '') {
            return 'otros';
        }

        return self::ENTITY_MODULE[$entity] ?? 'otros';
    }

    /**
     * @return list<string>
     */
    public static function entitiesFor(string $module): array
    {
        return array_keys(array_filter(
            self::ENTITY_MODULE,
            static fn (string $value): bool => $value === $module,
        ));
    }

    public static function moduleLabel(?string $module): string
    {
        return self::MODULE_LABELS[$module ?? ''] ?? ucfirst((string) $module);
    }

    public static function entityLabel(?string $entity): string
    {
        if ($entity === null || $entity === '') {
            return '—';
        }

        return self::ENTITY_LABELS[$entity] ?? ucfirst(str_replace('_', ' ', $entity));
    }

    public static function actionLabel(?string $action): string
    {
        if ($action === null || $action === '') {
            return '—';
        }

        return self::ACTION_LABELS[$action] ?? ucfirst(str_replace('_', ' ', $action));
    }

    public static function resultLabel(?string $result): string
    {
        return AuditResult::tryFrom($result ?? '')?->label() ?? '—';
    }
}
