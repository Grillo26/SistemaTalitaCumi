<?php

namespace App\Modules\Reportes\Queries\Alertas;

use App\Models\User;
use App\Modules\InscripcionesAtenciones\Contracts\EntidadesAlertaPagoContract;
use App\Modules\Organizacion\Contracts\BranchDirectoryContract;
use App\Modules\Pacientes\Contracts\TutorDirectoryContract;
use App\Modules\Pacientes\Contracts\TutorResumen;
use App\Modules\Pacientes\Support\PacientesPermission;
use App\Modules\Pagos\Contracts\Ingresos\IngresosReporteContract;
use App\Modules\Pagos\Contracts\PlanCuotas\CuotaAlertaItem;
use App\Modules\Pagos\Contracts\PlanCuotas\CuotasAlertaContract;
use App\Modules\Reportes\Enums\EstadoAlertaProximoPago;
use App\Modules\Reportes\Enums\TipoAlertaProximoPago;
use App\Modules\Reportes\Models\AlertaAtencion;
use App\Modules\Reportes\Support\Alertas\AlertaClaveGenerator;
use App\Modules\Reportes\Support\Alertas\AlertaFecha;
use App\Modules\Reportes\Support\Alertas\AlertaMessageBuilder;
use App\Modules\Reportes\Support\Alertas\AlertaPermission;
use App\Modules\Reportes\Support\Alertas\AlertaScopeResolver;
use App\Modules\Reportes\Support\Alertas\AlertaSettings;
use App\Modules\Reportes\Support\ReportesSettings;
use Throwable;

/**
 * Panel unificado de alertas de próximo pago (09.2/RF-002, RF-003, RF-004,
 * RF-009, RF-010).
 *
 * Las alertas activas se calculan en vivo. La única persistencia consultada
 * es la tabla de atenciones, que permite ocultar las ya contactadas.
 */
final class GetAlertasPanelQuery
{
    public function __construct(
        private readonly AlertaScopeResolver $scope,
        private readonly AlertaSettings $settings,
        private readonly EntidadesAlertaPagoContract $entidades,
        private readonly CuotasAlertaContract $cuotas,
        private readonly IngresosReporteContract $pagos,
        private readonly TutorDirectoryContract $tutores,
        private readonly BranchDirectoryContract $sucursales,
        private readonly AlertaMessageBuilder $mensajes,
        private readonly AlertaClaveGenerator $claves,
        private readonly ReportesSettings $reportes,
    ) {}

    /**
     * @param  array<string, mixed>  $filtros
     * @return array<string, mixed>
     */
    public function __invoke(
        array $filtros,
        User $actor,
        int $page = 1,
        int $perPage = 20,
        bool $todos = false,
    ): array {
        $sucursalSolicitada = isset($filtros['sucursal_id']) && $filtros['sucursal_id'] !== ''
            ? (int) $filtros['sucursal_id']
            : null;

        $scope = ($this->scope)($actor, $sucursalSolicitada);
        $hoy = $this->settings->hoy();
        $ventana = $this->settings->ventanaDias();

        $entidades = $this->entidades->activasParaAlerta($scope['sucursalIds']);
        $planes = $this->cuotas->planesActivos(array_map(
            static fn (array $entidad): array => [
                'tipo' => (string) $entidad['tipo_entidad'],
                'id' => (int) $entidad['entidad_id'],
            ],
            $entidades,
        ));

        $pagado = $this->pagos->pagadoPorEntidad(
            array_map(
                static fn (array $entidad): array => [
                    'tipo' => (string) $entidad['tipo_entidad'],
                    'id' => (int) $entidad['entidad_id'],
                ],
                $entidades,
            ),
            $hoy,
        );

        $sucursales = $this->sucursales->resumenes($scope['sucursalIds']);
        $entidadesPorClave = [];

        foreach ($entidades as $entidad) {
            $entidadesPorClave[$entidad['tipo_entidad'].':'.$entidad['entidad_id']] = $entidad;
        }

        $filas = $this->filasEntidades($entidades, $pagado, $planes, $sucursales, $hoy, $ventana);

        foreach ($this->cuotas->alertas($scope['sucursalIds'], $hoy, $ventana) as $cuota) {
            $entidad = $entidadesPorClave[$cuota->tipoEntidad.':'.$cuota->entidadId] ?? null;

            if ($entidad === null) {
                continue;
            }

            $filas[] = $this->filaCuota($cuota, $entidad, $sucursales);
        }

        $filas = $this->aplicarFiltros($filas, $filtros);

        $claves = array_values(array_map(
            static fn (array $fila): string => (string) $fila['clave'],
            $filas,
        ));

        $atenciones = $claves === []
            ? collect()
            : AlertaAtencion::query()->whereIn('clave', $claves)->get()->keyBy('clave');

        $puedeVerContacto = $actor->can(PacientesPermission::TUTOR_VIEW_CONTACT);
        $tutores = $this->resolverTutores($filas);

        foreach ($filas as &$fila) {
            $atencion = $atenciones->get($fila['clave']);
            $fila['atendida'] = $atencion !== null && $atencion->revertida_en === null;
            $fila['atencion'] = $this->atencion($atencion);

            $tutor = $tutores['resumenes'][$fila['tutor']['id']] ?? null;
            $contacto = $this->mensajes->construir(
                tutor: $tutor,
                tutorNombre: (string) $fila['tutor']['nombre_completo'],
                paciente: (string) $fila['paciente']['nombre_completo'],
                concepto: (string) $fila['concepto'],
                fecha: (string) $fila['fecha_referencia'],
                monto: (string) $fila['monto'],
                saldo: (string) $fila['saldo'],
                estado: (string) $fila['estado_label'],
                puedeVerContacto: $puedeVerContacto,
            );

            $fila['mensaje'] = $contacto['mensaje'];
            $fila['tutor']['telefono'] = $contacto['telefono'];
            $fila['tutor']['telefono_enmascarado'] = $contacto['telefono_enmascarado'];
            $fila['tutor']['whatsapp_disponible'] = $contacto['whatsapp_disponible'];
            $fila['whatsapp_url'] = $contacto['whatsapp_url'];
            $fila['tutor']['activo'] = $tutor?->activo ?? $fila['tutor']['activo'];
            $fila['can'] = [
                'atender' => $actor->can(AlertaPermission::ATENDER)
                    && ! $fila['atendida'],
                'revertir' => $actor->can(AlertaPermission::REVERTIR)
                    && $fila['atendida'],
                'ver_contacto' => $puedeVerContacto,
            ];
        }
        unset($fila);

        usort($filas, [$this, 'ordenar']);

        $incluirAtendidas = (bool) ($filtros['incluir_atendidas'] ?? false);
        $visibles = $incluirAtendidas
            ? $filas
            : array_values(array_filter($filas, static fn (array $fila): bool => ! $fila['atendida']));

        $resumen = $this->resumen($visibles, $filas);

        $total = count($visibles);
        $perPage = max(1, min($perPage, 50));
        $page = max(1, $page);
        $ultimaPagina = max(1, (int) ceil($total / $perPage));
        $page = min($page, $ultimaPagina);

        $data = $todos
            ? $visibles
            : array_slice($visibles, ($page - 1) * $perPage, $perPage);

        return [
            'data' => array_values($data),
            'resumen' => $resumen,
            'meta' => [
                'current_page' => $page,
                'last_page' => $ultimaPagina,
                'per_page' => $perPage,
                'total' => $total,
                'from' => $total === 0 ? 0 : (($page - 1) * $perPage) + 1,
                'to' => min($page * $perPage, $total),
            ],
            'links' => [],
            'ventana_dias' => $ventana,
            'hoy' => $hoy,
            'moneda' => $this->reportes->moneda(),
            'moneda_simbolo' => $this->reportes->simboloMoneda(),
            'centro' => $this->reportes->centro(),
            'sucursal_id' => $scope['sucursalId'],
            'consolidado' => $scope['consolidado'],
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $entidades
     * @param  array<string, string>  $pagado
     * @param  array<string, bool>  $planes
     * @param  array<int, mixed>  $sucursales
     * @return list<array<string, mixed>>
     */
    private function filasEntidades(
        array $entidades,
        array $pagado,
        array $planes,
        array $sucursales,
        string $hoy,
        int $ventana,
    ): array {
        $filas = [];

        foreach ($entidades as $entidad) {
            $claveEntidad = $entidad['tipo_entidad'].':'.$entidad['entidad_id'];
            $monto = bcadd((string) $entidad['monto_esperado'], '0', 2);
            $pagadoEntidad = bcadd((string) ($pagado[$claveEntidad] ?? '0.00'), '0', 2);
            $saldo = bcsub($monto, $pagadoEntidad, 2);

            if (bccomp($saldo, '0', 2) < 0) {
                $saldo = '0.00';
            }

            $dias = AlertaFecha::dias((string) $entidad['fecha_fin'], $hoy);
            $renovada = (bool) $entidad['renovada'] || (string) $entidad['estado'] === 'renovada';
            $enPausa = (bool) $entidad['en_pausa'];
            $conPlan = isset($planes[$claveEntidad]);

            $motivos = [];

            if (! $renovada && ! $enPausa && $dias <= $ventana) {
                $motivos[] = 'vencimiento';
            }

            if (! $conPlan && bccomp($saldo, '0', 2) > 0) {
                $motivos[] = 'saldo_pendiente';
            }

            if ($motivos === []) {
                continue;
            }

            $estado = in_array('vencimiento', $motivos, true)
                ? ($dias < 0
                    ? EstadoAlertaProximoPago::VENCIDA
                    : EstadoAlertaProximoPago::POR_VENCER)
                : EstadoAlertaProximoPago::SALDO_PENDIENTE;

            $sucursal = $sucursales[$entidad['sucursal_id']] ?? null;
            $referenciaTipo = (string) $entidad['tipo_entidad'];
            $clave = $this->claves->entidad(
                tipoEntidad: $referenciaTipo,
                entidadId: (int) $entidad['entidad_id'],
                sucursalId: (int) $entidad['sucursal_id'],
                fechaReferencia: (string) $entidad['fecha_fin'],
                estado: $estado->value,
                saldo: $estado === EstadoAlertaProximoPago::SALDO_PENDIENTE ? $saldo : null,
            );

            $filas[] = [
                'clave' => $clave,
                'tipo_alerta' => TipoAlertaProximoPago::ENTIDAD->value,
                'tipo_alerta_label' => TipoAlertaProximoPago::ENTIDAD->label(),
                'referencia_tipo' => $referenciaTipo,
                'referencia_tipo_label' => $this->referenciaLabel($referenciaTipo),
                'referencia_id' => (int) $entidad['entidad_id'],
                'sucursal' => [
                    'id' => (int) $entidad['sucursal_id'],
                    'codigo' => (string) ($sucursal?->codigo ?? $entidad['sucursal_codigo'] ?? ''),
                    'nombre' => (string) ($sucursal?->nombre ?? $entidad['sucursal_nombre'] ?? ''),
                ],
                'paciente' => [
                    'id' => (int) $entidad['paciente_id'],
                    'codigo' => $entidad['paciente_codigo'],
                    'nombre_completo' => (string) $entidad['paciente_nombre'],
                ],
                'tutor' => [
                    'id' => (int) $entidad['tutor_id'],
                    'nombre_completo' => (string) $entidad['tutor_nombre'],
                    'activo' => (bool) $entidad['tutor_activo'],
                ],
                'concepto' => $this->conceptoEntidad($referenciaTipo),
                'referencia' => (string) $entidad['referencia'],
                'fecha_referencia' => (string) $entidad['fecha_fin'],
                'dias' => $dias,
                'estado' => $estado->value,
                'estado_label' => $estado->label(),
                'motivos' => $motivos,
                'monto' => $monto,
                'pagado' => $pagadoEntidad,
                'saldo' => $saldo,
                'tiene_plan' => $conPlan,
            ];
        }

        return $filas;
    }

    /**
     * @param  array<string, mixed>  $entidad
     * @param  array<int, mixed>  $sucursales
     * @return array<string, mixed>
     */
    private function filaCuota(CuotaAlertaItem $cuota, array $entidad, array $sucursales): array
    {
        $sucursal = $sucursales[$cuota->sucursalId] ?? null;
        $estado = EstadoAlertaProximoPago::tryFrom($cuota->estado) ?? EstadoAlertaProximoPago::POR_VENCER;
        $clave = $this->claves->cuota(
            cuotaId: $cuota->cuotaId,
            sucursalId: $cuota->sucursalId,
            fechaReferencia: $cuota->fechaVencimiento,
            estado: $estado->value,
        );

        return [
            'clave' => $clave,
            'tipo_alerta' => TipoAlertaProximoPago::CUOTA->value,
            'tipo_alerta_label' => TipoAlertaProximoPago::CUOTA->label(),
            'referencia_tipo' => 'cuota',
            'referencia_tipo_label' => $this->referenciaLabel('cuota'),
            'referencia_id' => $cuota->cuotaId,
            'sucursal' => [
                'id' => $cuota->sucursalId,
                'codigo' => (string) ($sucursal?->codigo ?? ''),
                'nombre' => (string) ($sucursal?->nombre ?? $entidad['sucursal_nombre'] ?? ''),
            ],
            'paciente' => [
                'id' => $cuota->pacienteId,
                'codigo' => $cuota->pacienteCodigo,
                'nombre_completo' => $cuota->pacienteNombre,
            ],
            'tutor' => [
                'id' => $cuota->tutorId,
                'nombre_completo' => $cuota->tutorNombre,
                'activo' => (bool) ($entidad['tutor_activo'] ?? true),
            ],
            'concepto' => 'Cuota N° '.$cuota->numero,
            'referencia' => $cuota->entidadReferencia,
            'fecha_referencia' => $cuota->fechaVencimiento,
            'dias' => $cuota->diasParaVencer,
            'estado' => $estado->value,
            'estado_label' => $estado->label(),
            'motivos' => ['vencimiento'],
            'monto' => $cuota->monto,
            'pagado' => $cuota->montoPagado,
            'saldo' => $cuota->saldo,
            'tiene_plan' => true,
            'plan_id' => $cuota->planId,
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $filas
     * @param  array<string, mixed>  $filtros
     * @return list<array<string, mixed>>
     */
    private function aplicarFiltros(array $filas, array $filtros): array
    {
        $tipo = (string) ($filtros['tipo'] ?? 'todas');
        $estado = (string) ($filtros['estado'] ?? 'todas');
        $desde = isset($filtros['fecha_desde']) && $filtros['fecha_desde'] !== ''
            ? (string) $filtros['fecha_desde']
            : null;
        $hasta = isset($filtros['fecha_hasta']) && $filtros['fecha_hasta'] !== ''
            ? (string) $filtros['fecha_hasta']
            : null;
        $search = mb_strtolower(trim((string) ($filtros['search'] ?? '')));

        return array_values(array_filter($filas, static function (array $fila) use ($tipo, $estado, $desde, $hasta, $search): bool {
            if ($tipo === 'vencimiento' && ! in_array('vencimiento', $fila['motivos'], true)) {
                return false;
            }

            if ($tipo === 'saldo_pendiente' && ! in_array('saldo_pendiente', $fila['motivos'], true)) {
                return false;
            }

            if ($tipo === 'cuota' && $fila['tipo_alerta'] !== TipoAlertaProximoPago::CUOTA->value) {
                return false;
            }

            if ($tipo === 'entidad' && $fila['tipo_alerta'] !== TipoAlertaProximoPago::ENTIDAD->value) {
                return false;
            }

            if ($estado !== 'todas' && $fila['estado'] !== $estado) {
                return false;
            }

            if ($desde !== null && $fila['fecha_referencia'] < $desde) {
                return false;
            }

            if ($hasta !== null && $fila['fecha_referencia'] > $hasta) {
                return false;
            }

            if ($search !== '') {
                $texto = mb_strtolower(implode(' ', [
                    $fila['paciente']['nombre_completo'],
                    $fila['paciente']['codigo'] ?? '',
                    $fila['tutor']['nombre_completo'],
                    $fila['concepto'],
                    $fila['referencia'],
                ]));

                if (! str_contains($texto, $search)) {
                    return false;
                }
            }

            return true;
        }));
    }

    /**
     * @param  list<array<string, mixed>>  $filas
     * @return array{resumenes:array<int, TutorResumen>}
     */
    private function resolverTutores(array $filas): array
    {
        $ids = [];

        foreach ($filas as $fila) {
            $ids[] = (int) $fila['tutor']['id'];
        }

        try {
            return ['resumenes' => $this->tutores->resumenes($ids)];
        } catch (Throwable) {
            return ['resumenes' => []];
        }
    }

    /**
     * @param  list<array<string, mixed>>  $visibles
     * @param  list<array<string, mixed>>  $todas
     * @return array<string, mixed>
     */
    private function resumen(array $visibles, array $todas): array
    {
        $vencidas = 0;
        $porVencer = 0;
        $saldoPendiente = 0;
        $cuotas = 0;
        $saldoTotal = '0.00';

        foreach ($visibles as $fila) {
            match ($fila['estado']) {
                EstadoAlertaProximoPago::VENCIDA->value => $vencidas++,
                EstadoAlertaProximoPago::POR_VENCER->value => $porVencer++,
                default => $saldoPendiente++,
            };

            if ($fila['tipo_alerta'] === TipoAlertaProximoPago::CUOTA->value) {
                $cuotas++;
            }

            /*
             * Una entidad con plan activo ya está representada por sus cuotas:
             * su saldo global no se suma para no duplicar la deuda.
             */
            $aportaSaldo = $fila['tipo_alerta'] === TipoAlertaProximoPago::CUOTA->value
                || in_array('saldo_pendiente', $fila['motivos'], true);

            if ($aportaSaldo) {
                $saldoTotal = bcadd($saldoTotal, (string) $fila['saldo'], 2);
            }
        }

        return [
            'total' => count($visibles),
            'vencidas' => $vencidas,
            'por_vencer' => $porVencer,
            'saldo_pendiente' => $saldoPendiente,
            'cuotas' => $cuotas,
            'atendidas' => count(array_filter($todas, static fn (array $fila): bool => (bool) $fila['atendida'])),
            'saldo_total' => $saldoTotal,
        ];
    }

    /**
     * @param  array<string, mixed>|null  $atencion
     * @return array<string, mixed>|null
     */
    private function atencion(?AlertaAtencion $atencion): ?array
    {
        if ($atencion === null) {
            return null;
        }

        return [
            'id' => (int) $atencion->id,
            'atendida_en' => $atencion->atendida_en?->toIso8601String(),
            'usuario_id' => (int) $atencion->usuario_id,
            'observacion' => $atencion->observacion,
            'revertida_en' => $atencion->revertida_en?->toIso8601String(),
            'revertida_por' => $atencion->revertida_por,
            'motivo_reversion' => $atencion->motivo_reversion,
        ];
    }

    /**
     * @param  array<string, mixed>  $a
     * @param  array<string, mixed>  $b
     */
    public function ordenar(array $a, array $b): int
    {
        $orden = [
            EstadoAlertaProximoPago::VENCIDA->value => 0,
            EstadoAlertaProximoPago::POR_VENCER->value => 1,
            EstadoAlertaProximoPago::SALDO_PENDIENTE->value => 2,
        ];

        $comparacion = ($orden[$a['estado']] ?? 9) <=> ($orden[$b['estado']] ?? 9);

        if ($comparacion !== 0) {
            return $comparacion;
        }

        $comparacion = strcmp((string) $a['fecha_referencia'], (string) $b['fecha_referencia']);

        if ($comparacion !== 0) {
            return $comparacion;
        }

        return bccomp((string) $b['saldo'], (string) $a['saldo'], 2);
    }

    private function referenciaLabel(string $tipo): string
    {
        return match ($tipo) {
            'inscripcion_sala' => 'Inscripción a sala',
            'paquete_sesiones' => 'Paquete de sesiones',
            'cuota' => 'Cuota de plan',
            default => $tipo,
        };
    }

    private function conceptoEntidad(string $tipo): string
    {
        return match ($tipo) {
            'inscripcion_sala' => 'Inscripción a sala',
            'paquete_sesiones' => 'Paquete de sesiones',
            default => 'Servicio',
        };
    }
}
