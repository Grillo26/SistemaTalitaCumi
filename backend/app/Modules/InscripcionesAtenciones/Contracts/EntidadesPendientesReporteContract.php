<?php

namespace App\Modules\InscripcionesAtenciones\Contracts;

/**
 * Contrato de lectura para 9.1 — saldos pendientes generados en el período.
 *
 * Devuelve inscripciones a salas y paquetes de sesiones cuyo `fecha_inicio`
 * cae dentro del período. El cálculo del saldo lo completa Reportes con los
 * pagos vigentes que expone Pagos.
 */
interface EntidadesPendientesReporteContract
{
    /**
     * @param  list<int>  $sucursalIds
     * @return list<array{
     *     tipo_entidad:string,
     *     entidad_id:int,
     *     sucursal_id:int,
     *     paciente_id:int,
     *     paciente_nombre:string,
     *     servicio_id:int,
     *     servicio_nombre:string,
     *     fecha_inicio:string,
     *     monto_esperado:string,
     *     estado:string
     * }>
     */
    public function conInicioEn(array $sucursalIds, string $desde, string $hasta): array;
}
