<?php

namespace App\Modules\InscripcionesAtenciones\Contracts;

use App\Modules\InscripcionesAtenciones\Enums\EstadoInscripcionSala;
use App\Modules\InscripcionesAtenciones\Enums\EstadoPaqueteSesiones;
use App\Modules\InscripcionesAtenciones\Models\InscripcionSala;
use App\Modules\InscripcionesAtenciones\Models\PaqueteSesiones;

/**
 * Implementación de lectura para 9.1.
 *
 * No modifica entidades: solo lista inscripciones y paquetes que inician en
 * el período, con el nombre del paciente para el reporte de saldos pendientes.
 */
final class EloquentEntidadesPendientesReporte implements EntidadesPendientesReporteContract
{
    public function conInicioEn(array $sucursalIds, string $desde, string $hasta): array
    {
        if ($sucursalIds === []) {
            return [];
        }

        $inscripciones = InscripcionSala::query()
            ->leftJoin('paciente', 'paciente.id', '=', 'inscripcion_sala.paciente_id')
            ->leftJoin('servicio', 'servicio.id', '=', 'inscripcion_sala.servicio_id')
            ->whereIn('inscripcion_sala.sucursal_id', $sucursalIds)
            ->whereDate('inscripcion_sala.fecha_inicio', '>=', $desde)
            ->whereDate('inscripcion_sala.fecha_inicio', '<=', $hasta)
            ->get([
                'inscripcion_sala.id',
                'inscripcion_sala.sucursal_id',
                'inscripcion_sala.paciente_id',
                'inscripcion_sala.servicio_id',
                'servicio.nombre as servicio_nombre',
                'inscripcion_sala.fecha_inicio',
                'inscripcion_sala.monto_esperado',
                'inscripcion_sala.estado',
                'paciente.nombre',
                'paciente.apellido_paterno',
                'paciente.apellido_materno',
            ])
            ->map(function (InscripcionSala $inscripcion): array {
                return [
                    'tipo_entidad' => 'inscripcion_sala',
                    'entidad_id' => (int) $inscripcion->id,
                    'sucursal_id' => (int) $inscripcion->sucursal_id,
                    'paciente_id' => (int) $inscripcion->paciente_id,
                    'servicio_id' => (int) $inscripcion->servicio_id,
                    'servicio_nombre' => (string) $inscripcion->getAttribute('servicio_nombre'),
                    'paciente_nombre' => $this->nombrePaciente(
                        $inscripcion->getAttribute('nombre'),
                        $inscripcion->getAttribute('apellido_paterno'),
                        $inscripcion->getAttribute('apellido_materno'),
                        (int) $inscripcion->paciente_id,
                    ),
                    'fecha_inicio' => $inscripcion->fecha_inicio->toDateString(),
                    'monto_esperado' => (string) $inscripcion->monto_esperado,
                    'estado' => $this->estado($inscripcion->estado),
                ];
            })
            ->all();

        $paquetes = PaqueteSesiones::query()
            ->leftJoin('paciente', 'paciente.id', '=', 'paquete_sesiones.paciente_id')
            ->leftJoin('servicio', 'servicio.id', '=', 'paquete_sesiones.servicio_id')
            ->whereIn('paquete_sesiones.sucursal_id', $sucursalIds)
            ->whereDate('paquete_sesiones.fecha_inicio', '>=', $desde)
            ->whereDate('paquete_sesiones.fecha_inicio', '<=', $hasta)
            ->get([
                'paquete_sesiones.id',
                'paquete_sesiones.sucursal_id',
                'paquete_sesiones.paciente_id',
                'paquete_sesiones.servicio_id',
                'servicio.nombre as servicio_nombre',
                'paquete_sesiones.fecha_inicio',
                'paquete_sesiones.monto_esperado',
                'paquete_sesiones.estado',
                'paciente.nombre',
                'paciente.apellido_paterno',
                'paciente.apellido_materno',
            ])
            ->map(function (PaqueteSesiones $paquete): array {
                return [
                    'tipo_entidad' => 'paquete_sesiones',
                    'entidad_id' => (int) $paquete->id,
                    'sucursal_id' => (int) $paquete->sucursal_id,
                    'paciente_id' => (int) $paquete->paciente_id,
                    'servicio_id' => (int) $paquete->servicio_id,
                    'servicio_nombre' => (string) $paquete->getAttribute('servicio_nombre'),
                    'paciente_nombre' => $this->nombrePaciente(
                        $paquete->getAttribute('nombre'),
                        $paquete->getAttribute('apellido_paterno'),
                        $paquete->getAttribute('apellido_materno'),
                        (int) $paquete->paciente_id,
                    ),
                    'fecha_inicio' => $paquete->fecha_inicio->toDateString(),
                    'monto_esperado' => (string) $paquete->monto_esperado,
                    'estado' => $this->estado($paquete->estado),
                ];
            })
            ->all();

        return array_values(array_merge($inscripciones, $paquetes));
    }

    private function nombrePaciente(
        ?string $nombre,
        ?string $apellidoPaterno,
        ?string $apellidoMaterno,
        int $pacienteId,
    ): string {
        $completo = trim(implode(' ', array_filter(
            [$nombre, $apellidoPaterno, $apellidoMaterno],
            static fn (?string $valor): bool => filled($valor),
        )));

        return $completo !== '' ? $completo : 'Paciente #'.$pacienteId;
    }

    private function estado(EstadoInscripcionSala|EstadoPaqueteSesiones|string $estado): string
    {
        return $estado instanceof EstadoInscripcionSala || $estado instanceof EstadoPaqueteSesiones
            ? $estado->value
            : (string) $estado;
    }
}
