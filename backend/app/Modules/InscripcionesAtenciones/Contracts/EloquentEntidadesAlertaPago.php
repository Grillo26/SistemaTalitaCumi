<?php

namespace App\Modules\InscripcionesAtenciones\Contracts;

use Illuminate\Support\Facades\DB;

/**
 * Implementación de lectura de entidades para 9.2.
 *
 * No modifica datos ni audita. El panel de Reportes decide la ventana y
 * completa el saldo con los pagos vigentes.
 */
final class EloquentEntidadesAlertaPago implements EntidadesAlertaPagoContract
{
    public function activasParaAlerta(array $sucursalIds): array
    {
        if ($sucursalIds === []) {
            return [];
        }

        $inscripciones = DB::table('inscripcion_sala as i')
            ->leftJoin('paciente', 'paciente.id', '=', 'i.paciente_id')
            ->leftJoin('tutor', 'tutor.id', '=', 'i.tutor_responsable_id')
            ->leftJoin('sucursal', 'sucursal.id', '=', 'i.sucursal_id')
            ->leftJoin('servicio', 'servicio.id', '=', 'i.servicio_id')
            ->leftJoin('sala', 'sala.id', '=', 'i.sala_id')
            ->whereIn('i.sucursal_id', $sucursalIds)
            ->whereNotIn('i.estado', ['retirada'])
            ->where('paciente.estado', '!=', 'retirado')
            ->get([
                'i.id',
                'i.sucursal_id',
                'i.paciente_id',
                'i.tutor_responsable_id',
                'i.fecha_inicio',
                'i.fecha_fin',
                'i.monto_esperado',
                'i.estado',
                DB::raw("'inscripcion_sala' as tipo_entidad"),
                'sucursal.codigo as sucursal_codigo',
                'sucursal.nombre as sucursal_nombre',
                'paciente.codigo as paciente_codigo',
                'paciente.nombre as paciente_nombre',
                'paciente.apellido_paterno as paciente_apellido_paterno',
                'paciente.apellido_materno as paciente_apellido_materno',
                'paciente.estado as paciente_estado',
                'tutor.nombre_completo as tutor_nombre',
                'tutor.activo as tutor_activo',
                'servicio.nombre as servicio_nombre',
                'sala.nombre as sala_nombre',
                DB::raw('NULL as profesional_nombre'),
                DB::raw(
                    "CASE WHEN i.estado = 'en_pausa' THEN 1 ELSE 0 END as en_pausa",
                ),
                DB::raw(
                    'CASE WHEN EXISTS ('
                    .'SELECT 1 FROM inscripcion_sala r '
                    ."WHERE r.inscripcion_origen_id = i.id AND r.estado <> 'retirada'"
                    .') THEN 1 ELSE 0 END as renovada',
                ),
            ])
            ->map(fn (object $fila): array => $this->fila(
                $fila,
                (string) ($fila->sala_nombre ?? ''),
            ))
            ->all();

        $paquetes = DB::table('paquete_sesiones as p')
            ->leftJoin('paciente', 'paciente.id', '=', 'p.paciente_id')
            ->leftJoin('tutor', 'tutor.id', '=', 'p.tutor_responsable_id')
            ->leftJoin('sucursal', 'sucursal.id', '=', 'p.sucursal_id')
            ->leftJoin('servicio', 'servicio.id', '=', 'p.servicio_id')
            ->leftJoin('profesional', 'profesional.id', '=', 'p.profesional_id')
            ->whereIn('p.sucursal_id', $sucursalIds)
            ->whereNotIn('p.estado', ['retirado'])
            ->where('paciente.estado', '!=', 'retirado')
            ->get([
                'p.id',
                'p.sucursal_id',
                'p.paciente_id',
                'p.tutor_responsable_id',
                'p.fecha_inicio',
                'p.fecha_fin',
                'p.monto_esperado',
                'p.estado',
                DB::raw("'paquete_sesiones' as tipo_entidad"),
                'sucursal.codigo as sucursal_codigo',
                'sucursal.nombre as sucursal_nombre',
                'paciente.codigo as paciente_codigo',
                'paciente.nombre as paciente_nombre',
                'paciente.apellido_paterno as paciente_apellido_paterno',
                'paciente.apellido_materno as paciente_apellido_materno',
                'paciente.estado as paciente_estado',
                'tutor.nombre_completo as tutor_nombre',
                'tutor.activo as tutor_activo',
                'servicio.nombre as servicio_nombre',
                DB::raw('NULL as sala_nombre'),
                'profesional.nombre_completo as profesional_nombre',
                DB::raw(
                    "CASE WHEN p.estado = 'en_pausa' THEN 1 ELSE 0 END as en_pausa",
                ),
                DB::raw(
                    'CASE WHEN EXISTS ('
                    .'SELECT 1 FROM paquete_sesiones r '
                    ."WHERE r.paquete_origen_id = p.id AND r.estado <> 'retirado'"
                    .') THEN 1 ELSE 0 END as renovada',
                ),
            ])
            ->map(fn (object $fila): array => $this->fila(
                $fila,
                (string) ($fila->profesional_nombre ?? ''),
            ))
            ->all();

        return array_values(array_merge($inscripciones, $paquetes));
    }

    /**
     * @return array<string, mixed>
     */
    private function fila(object $fila, string $detalle): array
    {
        $servicio = trim((string) ($fila->servicio_nombre ?? ''));
        $detalle = trim($detalle);

        return [
            'tipo_entidad' => (string) $fila->tipo_entidad,
            'entidad_id' => (int) $fila->id,
            'sucursal_id' => (int) $fila->sucursal_id,
            'sucursal_codigo' => $fila->sucursal_codigo === null ? null : (string) $fila->sucursal_codigo,
            'sucursal_nombre' => $fila->sucursal_nombre === null ? null : (string) $fila->sucursal_nombre,
            'paciente_id' => (int) $fila->paciente_id,
            'paciente_codigo' => $fila->paciente_codigo === null ? null : (string) $fila->paciente_codigo,
            'paciente_nombre' => $this->nombrePaciente($fila),
            'paciente_estado' => (string) $fila->paciente_estado,
            'tutor_id' => (int) $fila->tutor_responsable_id,
            'tutor_nombre' => $fila->tutor_nombre === null ? '' : (string) $fila->tutor_nombre,
            'tutor_activo' => (bool) $fila->tutor_activo,
            'servicio_nombre' => $servicio !== '' ? $servicio : 'Servicio',
            'referencia' => trim(implode(' · ', array_filter([$servicio, $detalle]))),
            'fecha_inicio' => (string) $fila->fecha_inicio,
            'fecha_fin' => (string) $fila->fecha_fin,
            'monto_esperado' => (string) $fila->monto_esperado,
            'estado' => (string) $fila->estado,
            'renovada' => (bool) $fila->renovada,
            'en_pausa' => (bool) $fila->en_pausa,
        ];
    }

    private function nombrePaciente(object $fila): string
    {
        $completo = trim(implode(' ', array_filter([
            (string) ($fila->paciente_nombre ?? ''),
            (string) ($fila->paciente_apellido_paterno ?? ''),
            (string) ($fila->paciente_apellido_materno ?? ''),
        ], static fn (string $valor): bool => trim($valor) !== '')));

        return $completo !== '' ? $completo : 'Paciente #'.(int) $fila->paciente_id;
    }
}
