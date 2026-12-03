<?php

namespace App\Modules\InscripcionesAtenciones\Contracts;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Implementación de lectura de 9.3.
 *
 * No modifica entidades ni aplica permisos: Reportes resuelve las sucursales
 * y los tipos permitidos antes de invocar este contrato.
 */
final class EloquentEntidadesVencidasReporte implements EntidadesVencidasReporteContract
{
    public function listar(
        array $sucursalIds,
        array $tiposPermitidos,
        array $filtros,
        string $limite,
    ): array {
        if ($sucursalIds === [] || $tiposPermitidos === []) {
            return [];
        }

        $tipoSolicitado = isset($filtros['tipo_entidad']) && $filtros['tipo_entidad'] !== ''
            ? (string) $filtros['tipo_entidad']
            : null;

        if ($tipoSolicitado !== null && ! in_array($tipoSolicitado, $tiposPermitidos, true)) {
            return [];
        }

        $tipos = $tipoSolicitado === null ? $tiposPermitidos : [$tipoSolicitado];

        $query = DB::query()->fromSub($this->unionQuery(), 'v')
            ->whereIn('v.sucursal_id', $sucursalIds)
            ->whereIn('v.tipo_entidad', $tipos)
            ->where('v.paciente_estado', '!=', 'retirado')
            ->where('v.fecha_fin', '<=', $limite);

        if (! (bool) ($filtros['incluir_retiradas'] ?? false)) {
            $query->where('v.retirada', 0);
        }

        if (! empty($filtros['area_id'])) {
            $query->where('v.area_id', (int) $filtros['area_id']);
        }

        if (! empty($filtros['servicio_id'])) {
            $query->where('v.servicio_id', (int) $filtros['servicio_id']);
        }

        if (! empty($filtros['profesional_id'])) {
            $query->where('v.profesional_id', (int) $filtros['profesional_id']);
        }

        if (! empty($filtros['periodo_desde'])) {
            $query->where('v.fecha_fin', '>=', (string) $filtros['periodo_desde']);
        }

        if (! empty($filtros['periodo_hasta'])) {
            $query->where('v.fecha_fin', '<=', (string) $filtros['periodo_hasta']);
        }

        if (! empty($filtros['search'])) {
            $like = '%'.mb_strtolower(trim((string) $filtros['search'])).'%';

            $query->where(function ($query) use ($like): void {
                $query
                    ->whereRaw('lower(v.paciente_nombre) like ?', [$like])
                    ->orWhereRaw('lower(coalesce(v.paciente_apellido_paterno, \'\')) like ?', [$like])
                    ->orWhereRaw('lower(coalesce(v.paciente_apellido_materno, \'\')) like ?', [$like])
                    ->orWhereRaw('lower(coalesce(v.paciente_codigo, \'\')) like ?', [$like])
                    ->orWhereRaw('lower(coalesce(v.paciente_ci, \'\')) like ?', [$like])
                    ->orWhereRaw('lower(coalesce(v.tutor_nombre, \'\')) like ?', [$like]);
            });
        }

        return $query
            ->orderBy('v.fecha_fin')
            ->orderBy('v.tipo_entidad')
            ->orderBy('v.entidad_id')
            ->get()
            ->map(fn (object $fila): array => $this->fila($fila))
            ->all();
    }

    private function unionQuery(): Builder
    {
        $inscripciones = DB::table('inscripcion_sala as i')
            ->select([
                'i.id as entidad_id',
                'i.sucursal_id',
                'sucursal.codigo as sucursal_codigo',
                'sucursal.nombre as sucursal_nombre',
                'i.paciente_id',
                'paciente.codigo as paciente_codigo',
                'paciente.nombre as paciente_nombre',
                'paciente.apellido_paterno as paciente_apellido_paterno',
                'paciente.apellido_materno as paciente_apellido_materno',
                'paciente.ci as paciente_ci',
                'paciente.estado as paciente_estado',
                'tutor.id as tutor_id',
                'tutor.nombre_completo as tutor_nombre',
                'sala.area_id as area_id',
                'area_sala.nombre as area_nombre',
                'i.servicio_id',
                'servicio.nombre as servicio_nombre',
                'servicio.activo as servicio_activo',
                'i.sala_id',
                'sala.nombre as sala_nombre',
                'sala.activo as sala_activo',
                DB::raw('NULL as profesional_id'),
                DB::raw('NULL as profesional_nombre'),
                DB::raw('NULL as cantidad_sesiones'),
                'i.fecha_inicio',
                'i.fecha_fin',
                'i.monto_esperado',
                'i.estado as estado_almacenado',
                DB::raw("'inscripcion_sala' as tipo_entidad"),
                DB::raw("CASE WHEN i.estado = 'retirada' THEN 1 ELSE 0 END as retirada"),
                DB::raw("CASE WHEN i.estado = 'en_pausa' THEN 1 ELSE 0 END as en_pausa"),
                DB::raw(
                    'CASE WHEN EXISTS ('
                    .'SELECT 1 FROM inscripcion_sala r '
                    ."WHERE r.inscripcion_origen_id = i.id AND r.estado <> 'retirada'"
                    .') THEN 1 ELSE 0 END as renovada',
                ),
            ])
            ->leftJoin('paciente', 'paciente.id', '=', 'i.paciente_id')
            ->leftJoin('tutor', 'tutor.id', '=', 'i.tutor_responsable_id')
            ->leftJoin('sucursal', 'sucursal.id', '=', 'i.sucursal_id')
            ->leftJoin('servicio', 'servicio.id', '=', 'i.servicio_id')
            ->leftJoin('sala', 'sala.id', '=', 'i.sala_id')
            ->leftJoin('area as area_sala', 'area_sala.id', '=', 'sala.area_id');

        $paquetes = DB::table('paquete_sesiones as p')
            ->select([
                'p.id as entidad_id',
                'p.sucursal_id',
                'sucursal.codigo as sucursal_codigo',
                'sucursal.nombre as sucursal_nombre',
                'p.paciente_id',
                'paciente.codigo as paciente_codigo',
                'paciente.nombre as paciente_nombre',
                'paciente.apellido_paterno as paciente_apellido_paterno',
                'paciente.apellido_materno as paciente_apellido_materno',
                'paciente.ci as paciente_ci',
                'paciente.estado as paciente_estado',
                'tutor.id as tutor_id',
                'tutor.nombre_completo as tutor_nombre',
                'servicio.area_id as area_id',
                'area_servicio.nombre as area_nombre',
                'p.servicio_id',
                'servicio.nombre as servicio_nombre',
                'servicio.activo as servicio_activo',
                DB::raw('NULL as sala_id'),
                DB::raw('NULL as sala_nombre'),
                DB::raw('NULL as sala_activo'),
                'p.profesional_id',
                'profesional.nombre_completo as profesional_nombre',
                'p.cantidad_sesiones',
                'p.fecha_inicio',
                'p.fecha_fin',
                'p.monto_esperado',
                'p.estado as estado_almacenado',
                DB::raw("'paquete_sesiones' as tipo_entidad"),
                DB::raw("CASE WHEN p.estado = 'retirado' THEN 1 ELSE 0 END as retirada"),
                DB::raw("CASE WHEN p.estado = 'en_pausa' THEN 1 ELSE 0 END as en_pausa"),
                DB::raw(
                    'CASE WHEN EXISTS ('
                    .'SELECT 1 FROM paquete_sesiones r '
                    ."WHERE r.paquete_origen_id = p.id AND r.estado <> 'retirado'"
                    .') THEN 1 ELSE 0 END as renovada',
                ),
            ])
            ->leftJoin('paciente', 'paciente.id', '=', 'p.paciente_id')
            ->leftJoin('tutor', 'tutor.id', '=', 'p.tutor_responsable_id')
            ->leftJoin('sucursal', 'sucursal.id', '=', 'p.sucursal_id')
            ->leftJoin('servicio', 'servicio.id', '=', 'p.servicio_id')
            ->leftJoin('profesional', 'profesional.id', '=', 'p.profesional_id')
            ->leftJoin('area as area_servicio', 'area_servicio.id', '=', 'servicio.area_id');

        return $inscripciones->unionAll($paquetes);
    }

    /**
     * @return array<string, mixed>
     */
    private function fila(object $fila): array
    {
        $nombrePaciente = trim(implode(' ', array_filter([
            (string) ($fila->paciente_nombre ?? ''),
            (string) ($fila->paciente_apellido_paterno ?? ''),
            (string) ($fila->paciente_apellido_materno ?? ''),
        ], static fn (string $valor): bool => trim($valor) !== '')));

        return [
            'tipo_entidad' => (string) $fila->tipo_entidad,
            'entidad_id' => (int) $fila->entidad_id,
            'sucursal_id' => (int) $fila->sucursal_id,
            'sucursal_codigo' => $fila->sucursal_codigo === null ? null : (string) $fila->sucursal_codigo,
            'sucursal_nombre' => $fila->sucursal_nombre === null ? null : (string) $fila->sucursal_nombre,
            'paciente_id' => (int) $fila->paciente_id,
            'paciente_codigo' => $fila->paciente_codigo === null ? null : (string) $fila->paciente_codigo,
            'paciente_nombre' => $nombrePaciente !== '' ? $nombrePaciente : 'Paciente #'.(int) $fila->paciente_id,
            'paciente_estado' => (string) $fila->paciente_estado,
            'tutor_id' => (int) $fila->tutor_id,
            'tutor_nombre' => $fila->tutor_nombre === null ? '' : (string) $fila->tutor_nombre,
            'area_id' => $fila->area_id === null ? null : (int) $fila->area_id,
            'area_nombre' => $fila->area_nombre === null ? null : (string) $fila->area_nombre,
            'servicio_id' => (int) $fila->servicio_id,
            'servicio_nombre' => $fila->servicio_nombre === null ? 'Servicio' : (string) $fila->servicio_nombre,
            'servicio_activo' => (bool) $fila->servicio_activo,
            'sala_id' => $fila->sala_id === null ? null : (int) $fila->sala_id,
            'sala_nombre' => $fila->sala_nombre === null ? null : (string) $fila->sala_nombre,
            'sala_activo' => $fila->sala_activo === null ? null : (bool) $fila->sala_activo,
            'profesional_id' => $fila->profesional_id === null ? null : (int) $fila->profesional_id,
            'profesional_nombre' => $fila->profesional_nombre === null ? null : (string) $fila->profesional_nombre,
            'cantidad_sesiones' => $fila->cantidad_sesiones === null ? null : (int) $fila->cantidad_sesiones,
            'fecha_inicio' => (string) $fila->fecha_inicio,
            'fecha_fin' => (string) $fila->fecha_fin,
            'monto_esperado' => (string) $fila->monto_esperado,
            'estado_almacenado' => (string) $fila->estado_almacenado,
            'renovada' => (bool) $fila->renovada,
            'retirada' => (bool) $fila->retirada,
            'en_pausa' => (bool) $fila->en_pausa,
        ];
    }
}
