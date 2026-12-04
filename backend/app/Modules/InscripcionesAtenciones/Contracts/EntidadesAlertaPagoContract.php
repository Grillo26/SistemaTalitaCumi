<?php

namespace App\Modules\InscripcionesAtenciones\Contracts;

/**
 * Contrato de lectura para 9.2 — Alertas de próximo pago.
 *
 * Devuelve las inscripciones y paquetes no retirados de un paciente no
 * retirado. El teléfono del tutor no forma parte de este contrato: 9.2 lo
 * resuelve por `TutorDirectoryContract`.
 */
interface EntidadesAlertaPagoContract
{
    /**
     * @param  list<int>  $sucursalIds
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
     *     tutor_activo:bool,
     *     servicio_nombre:string,
     *     referencia:string,
     *     fecha_inicio:string,
     *     fecha_fin:string,
     *     monto_esperado:string,
     *     estado:string,
     *     renovada:bool,
     *     en_pausa:bool
     * }>
     */
    public function activasParaAlerta(array $sucursalIds): array;
}
