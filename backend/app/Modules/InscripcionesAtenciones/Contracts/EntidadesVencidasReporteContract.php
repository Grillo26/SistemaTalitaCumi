<?php

namespace App\Modules\InscripcionesAtenciones\Contracts;

/**
 * Contrato de lectura para 9.3 — Inscripciones vencidas y por vencer.
 *
 * Devuelve inscripciones y paquetes de pacientes no retirados. El reporte
 * de Reportes decide la ventana, el estado y el resumen; este contrato solo
 * aplica los filtros de alcance y catálogo.
 */
interface EntidadesVencidasReporteContract
{
    /**
     * @param  list<int>  $sucursalIds
     * @param  list<string>  $tiposPermitidos
     * @param  array<string, mixed>  $filtros
     * @return list<array{
     *     tipo_entidad:string,
     *     entidad_id:int,
     *     sucursal_id:int,
     *     sucursal_codigo:?string,
     *     sucursal_nombre:?string,
     *     paciente_id:int,
     *     paciente_codigo:?string,
     *     paciente_nombre:string,
     *     paciente_estado:string,
     *     tutor_id:int,
     *     tutor_nombre:string,
     *     area_id:?int,
     *     area_nombre:?string,
     *     servicio_id:int,
     *     servicio_nombre:string,
     *     servicio_activo:bool,
     *     sala_id:?int,
     *     sala_nombre:?string,
     *     sala_activo:?bool,
     *     profesional_id:?int,
     *     profesional_nombre:?string,
     *     cantidad_sesiones:?int,
     *     fecha_inicio:string,
     *     fecha_fin:string,
     *     monto_esperado:string,
     *     estado_almacenado:string,
     *     renovada:bool,
     *     retirada:bool,
     *     en_pausa:bool
     * }>
     */
    public function listar(
        array $sucursalIds,
        array $tiposPermitidos,
        array $filtros,
        string $limite,
    ): array;
}
