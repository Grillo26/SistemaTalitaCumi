<?php

namespace App\Modules\Reportes\Support\Ingresos;

use App\Modules\Organizacion\Contracts\BranchResumen;

/**
 * Compone la respuesta del reporte 9.1 a partir de los agregados de Pagos y
 * de las entidades de Inscripciones.
 *
 * Todos los montos se operan con bcmath y se devuelven como string de dos
 * decimales. La UI y el PDF consumen exactamente el mismo arreglo.
 */
final class BuildIngresoReporte
{
    private const CONCEPTOS_DEFECTO = [
        'inscripcion_sala' => ['label' => 'Inscripciones a salas', 'orden' => 10],
        'paquete_sesiones' => ['label' => 'Paquetes de sesiones', 'orden' => 20],
        'atencion_entrevista' => ['label' => 'Entrevistas', 'orden' => 30],
        'atencion_diagnostico' => ['label' => 'Diagnósticos', 'orden' => 40],
        'venta_material' => ['label' => 'Ventas de materiales', 'orden' => 50],
    ];

    /**
     * @param  array{sucursalIds:list<int>, sucursalId:?int, consolidado:bool}  $scope
     * @param  list<BranchResumen|array<string, mixed>>  $sucursales
     * @param  list<array{codigo:string, nombre:string, orden:int}>  $medios
     * @param  list<array<string, mixed>>  $pagos
     * @param  list<array<string, mixed>>  $anulaciones
     * @param  list<array<string, mixed>>  $entidades
     * @param  array<string, string>  $pagadoPorEntidad
     * @param  array{nombre:string, direccion:string, telefono:string}  $centro
     * @return array<string, mixed>
     */
    public function __invoke(
        IngresoPeriodo $periodo,
        array $scope,
        array $sucursales,
        array $medios,
        array $pagos,
        array $anulaciones,
        array $entidades,
        array $pagadoPorEntidad,
        array $centro,
        string $moneda,
        string $simbolo,
        string $generadoEn,
    ): array {
        $sucursalesNormalizadas = $this->normalizarSucursales($sucursales);
        $mediosNormalizados = $this->normalizarMedios($medios);

        $conceptos = $this->conceptos();
        $porConcepto = [];
        $porDia = [];
        $porSucursal = [];
        $porSucursalConcepto = [];

        foreach ($conceptos as $clave => $configuracion) {
            $porConcepto[$clave] = $this->filaVacia($mediosNormalizados);
        }

        foreach ($periodo->dias as $dia) {
            $porDia[$dia] = $this->filaVacia($mediosNormalizados);
        }

        foreach ($scope['sucursalIds'] as $sucursalId) {
            $porSucursal[$sucursalId] = $this->filaVacia($mediosNormalizados);
        }

        $porMedio = [];

        foreach ($mediosNormalizados as $medio) {
            $porMedio[$medio['codigo']] = [
                'cantidad' => 0,
                'cantidad_anulaciones' => 0,
                'bruto' => '0.00',
                'anulado' => '0.00',
            ];
        }

        $total = ['cantidad' => 0, 'cantidad_anulaciones' => 0, 'bruto' => '0.00', 'anulado' => '0.00'];

        foreach ($pagos as $pago) {
            $concepto = (string) $pago['concepto'];
            $medio = $this->ensureMedio($mediosNormalizados, $porMedio, (string) $pago['medio_pago']);
            $monto = bcadd((string) $pago['monto'], '0', 2);
            $cantidad = (int) $pago['cantidad'];
            $fecha = (string) $pago['fecha'];
            $sucursalId = (int) $pago['sucursal_id'];

            $porConcepto[$concepto] ??= $this->filaVacia($mediosNormalizados);
            $porDia[$fecha] ??= $this->filaVacia($mediosNormalizados);
            $porSucursal[$sucursalId] ??= $this->filaVacia($mediosNormalizados);
            $porSucursalConcepto[$sucursalId][$concepto] ??= $this->filaVacia($mediosNormalizados);

            $this->acumularBruto($total, $medio, $monto, $cantidad);
            $this->acumularBruto($porConcepto[$concepto], $medio, $monto, $cantidad);
            $this->acumularBruto($porDia[$fecha], $medio, $monto, $cantidad);
            $this->acumularBruto($porSucursal[$sucursalId], $medio, $monto, $cantidad);
            $this->acumularBruto($porSucursalConcepto[$sucursalId][$concepto], $medio, $monto, $cantidad);

            $porMedio[$medio]['cantidad'] += $cantidad;
            $porMedio[$medio]['bruto'] = bcadd($porMedio[$medio]['bruto'], $monto, 2);
        }

        $anulacionesPorMotivo = [];

        foreach ($anulaciones as $anulacion) {
            $concepto = (string) $anulacion['concepto'];
            $medio = $this->ensureMedio($mediosNormalizados, $porMedio, (string) $anulacion['medio_pago']);
            $monto = bcadd((string) $anulacion['monto'], '0', 2);
            $cantidad = (int) $anulacion['cantidad'];
            $fecha = (string) $anulacion['fecha'];
            $sucursalId = (int) $anulacion['sucursal_id'];
            $motivoCodigo = (string) $anulacion['motivo_codigo'];
            $motivoNombre = (string) $anulacion['motivo_nombre'];

            $porConcepto[$concepto] ??= $this->filaVacia($mediosNormalizados);
            $porDia[$fecha] ??= $this->filaVacia($mediosNormalizados);
            $porSucursal[$sucursalId] ??= $this->filaVacia($mediosNormalizados);
            $porSucursalConcepto[$sucursalId][$concepto] ??= $this->filaVacia($mediosNormalizados);
            $anulacionesPorMotivo[$motivoCodigo] ??= [
                'motivo_codigo' => $motivoCodigo,
                'motivo_nombre' => $motivoNombre,
                'cantidad' => 0,
                'monto' => '0.00',
            ];

            $this->acumularAnulado($total, $medio, $monto, $cantidad);
            $this->acumularAnulado($porConcepto[$concepto], $medio, $monto, $cantidad);
            $this->acumularAnulado($porDia[$fecha], $medio, $monto, $cantidad);
            $this->acumularAnulado($porSucursal[$sucursalId], $medio, $monto, $cantidad);
            $this->acumularAnulado($porSucursalConcepto[$sucursalId][$concepto], $medio, $monto, $cantidad);

            $porMedio[$medio]['cantidad_anulaciones'] += $cantidad;
            $porMedio[$medio]['anulado'] = bcadd($porMedio[$medio]['anulado'], $monto, 2);

            $anulacionesPorMotivo[$motivoCodigo]['cantidad'] += $cantidad;
            $anulacionesPorMotivo[$motivoCodigo]['monto'] = bcadd(
                $anulacionesPorMotivo[$motivoCodigo]['monto'],
                $monto,
                2,
            );
        }

        $porConceptoSalida = [];

        foreach ($conceptos as $clave => $configuracion) {
            $fila = $porConcepto[$clave] ?? $this->filaVacia($mediosNormalizados);
            $porConceptoSalida[] = $this->filaSalida($fila, $mediosNormalizados) + [
                'concepto' => $clave,
                'label' => (string) $configuracion['label'],
                'disponible' => $clave !== 'venta_material'
                    || (bool) config('reportes.ventas_materiales_habilitadas', false),
            ];
        }

        if (isset($porConcepto['otro']) && $porConcepto['otro']['cantidad'] > 0) {
            $porConceptoSalida[] = $this->filaSalida($porConcepto['otro'], $mediosNormalizados) + [
                'concepto' => 'otro',
                'label' => 'Otros',
                'disponible' => true,
            ];
        }

        $porDiaSalida = [];

        foreach ($periodo->dias as $dia) {
            $porDiaSalida[] = $this->filaSalida(
                $porDia[$dia] ?? $this->filaVacia($mediosNormalizados),
                $mediosNormalizados,
            ) + ['fecha' => $dia];
        }

        $porMedioSalida = [];

        foreach ($mediosNormalizados as $medio) {
            $codigo = $medio['codigo'];
            $fila = $porMedio[$codigo] ?? ['cantidad' => 0, 'cantidad_anulaciones' => 0, 'bruto' => '0.00', 'anulado' => '0.00'];
            $porMedioSalida[] = [
                'codigo' => $codigo,
                'nombre' => $medio['nombre'],
                'cantidad' => $fila['cantidad'],
                'cantidad_anulaciones' => $fila['cantidad_anulaciones'],
                'bruto' => $fila['bruto'],
                'anulado' => $fila['anulado'],
                'neto' => bcsub($fila['bruto'], $fila['anulado'], 2),
            ];
        }

        $porSucursalSalida = [];

        if ($scope['consolidado']) {
            foreach ($scope['sucursalIds'] as $sucursalId) {
                $resumenSucursal = $porSucursal[$sucursalId] ?? $this->filaVacia($mediosNormalizados);
                $conceptosSucursal = [];

                foreach ($conceptos as $clave => $configuracion) {
                    $filaConcepto = $porSucursalConcepto[$sucursalId][$clave]
                        ?? $this->filaVacia($mediosNormalizados);

                    $conceptosSucursal[] = $this->filaSalida($filaConcepto, $mediosNormalizados) + [
                        'concepto' => $clave,
                        'label' => (string) $configuracion['label'],
                        'disponible' => $clave !== 'venta_material'
                            || (bool) config('reportes.ventas_materiales_habilitadas', false),
                    ];
                }

                if (($porSucursalConcepto[$sucursalId]['otro']['cantidad'] ?? 0) > 0) {
                    $conceptosSucursal[] = $this->filaSalida(
                        $porSucursalConcepto[$sucursalId]['otro'],
                        $mediosNormalizados,
                    ) + [
                        'concepto' => 'otro',
                        'label' => 'Otros',
                        'disponible' => true,
                    ];
                }

                $branch = $sucursalesNormalizadas[$sucursalId] ?? [
                    'id' => $sucursalId,
                    'codigo' => 'S-'.$sucursalId,
                    'nombre' => 'Sucursal '.$sucursalId,
                ];

                $porSucursalSalida[] = [
                    'sucursal_id' => $sucursalId,
                    'codigo' => $branch['codigo'],
                    'nombre' => $branch['nombre'],
                    'resumen' => $this->filaSalida($resumenSucursal, $mediosNormalizados),
                    'por_concepto' => $conceptosSucursal,
                ];
            }
        }

        $anulacionesPorMedio = [];

        foreach ($mediosNormalizados as $medio) {
            $codigo = $medio['codigo'];
            $fila = $porMedio[$codigo] ?? ['cantidad_anulaciones' => 0, 'anulado' => '0.00'];
            $anulacionesPorMedio[] = [
                'codigo' => $codigo,
                'nombre' => $medio['nombre'],
                'cantidad' => (int) ($fila['cantidad_anulaciones'] ?? 0),
                'monto' => (string) ($fila['anulado'] ?? '0.00'),
            ];
        }

        $anulacionesPorConcepto = [];

        foreach ($porConceptoSalida as $filaConcepto) {
            $anulacionesPorConcepto[] = [
                'concepto' => $filaConcepto['concepto'],
                'label' => $filaConcepto['label'],
                'cantidad' => $filaConcepto['cantidad_anulaciones'],
                'monto' => $filaConcepto['anulado'],
            ];
        }

        $porMotivoSalida = array_values($anulacionesPorMotivo);
        usort($porMotivoSalida, static function (array $a, array $b): int {
            $comparacion = bccomp((string) $b['monto'], (string) $a['monto'], 2);

            return $comparacion !== 0 ? $comparacion : strcmp((string) $a['motivo_codigo'], (string) $b['motivo_codigo']);
        });

        $saldos = $this->calcularSaldos(
            $entidades,
            $pagadoPorEntidad,
            $sucursalesNormalizadas,
            $conceptos,
        );

        $ventaMaterial = null;

        foreach ($porConceptoSalida as $filaConcepto) {
            if ($filaConcepto['concepto'] === 'venta_material') {
                $ventaMaterial = $filaConcepto;
                break;
            }
        }

        $resumen = [
            'pagos_cantidad' => $total['cantidad'],
            'pagos_anulados_cantidad' => $total['cantidad_anulaciones'],
            'bruto' => $total['bruto'],
            'anulado' => $total['anulado'],
            'neto' => bcsub($total['bruto'], $total['anulado'], 2),
            'por_medio' => $porMedioSalida,
            'ventas_materiales' => [
                'monto' => $ventaMaterial['neto'] ?? '0.00',
                'cantidad' => $ventaMaterial['cantidad'] ?? 0,
                'disponible' => $ventaMaterial['disponible'] ?? false,
            ],
            'saldos_pendientes' => [
                'monto' => $saldos['monto'],
                'cantidad' => $saldos['cantidad'],
            ],
        ];

        return [
            'periodo' => $periodo->toArray(),
            'sucursales' => array_values($sucursalesNormalizadas),
            'consolidado' => $scope['consolidado'],
            'medios' => $mediosNormalizados,
            'centro' => $centro,
            'moneda' => $moneda,
            'moneda_simbolo' => $simbolo,
            'generado_en' => $generadoEn,
            'resumen' => $resumen,
            'por_concepto' => $porConceptoSalida,
            'por_dia' => $porDiaSalida,
            'por_sucursal' => $porSucursalSalida,
            'anulaciones' => [
                'cantidad' => $total['cantidad_anulaciones'],
                'monto' => $total['anulado'],
                'por_medio' => $anulacionesPorMedio,
                'por_motivo' => $porMotivoSalida,
                'por_concepto' => $anulacionesPorConcepto,
            ],
            'saldos_pendientes' => $saldos,
        ];
    }

    /**
     * @param  list<array{codigo:string, nombre:string, orden:int}>  $medios
     * @return array<string, mixed>
     */
    private function filaVacia(array $medios): array
    {
        $porMedio = [];

        foreach ($medios as $medio) {
            $porMedio[$medio['codigo']] = ['cantidad' => 0, 'bruto' => '0.00', 'anulado' => '0.00'];
        }

        return [
            'cantidad' => 0,
            'cantidad_anulaciones' => 0,
            'bruto' => '0.00',
            'anulado' => '0.00',
            'por_medio' => $porMedio,
        ];
    }

    /**
     * @param  array<string, mixed>  $fila
     * @param  list<array{codigo:string, nombre:string, orden:int}>  $medios
     * @return array<string, mixed>
     */
    private function filaSalida(array $fila, array $medios): array
    {
        $porMedio = [];

        foreach ($medios as $medio) {
            $codigo = $medio['codigo'];
            $valores = $fila['por_medio'][$codigo] ?? ['cantidad' => 0, 'bruto' => '0.00', 'anulado' => '0.00'];
            $porMedio[$codigo] = [
                'cantidad' => (int) $valores['cantidad'],
                'bruto' => (string) $valores['bruto'],
                'anulado' => (string) $valores['anulado'],
                'neto' => bcsub((string) $valores['bruto'], (string) $valores['anulado'], 2),
            ];
        }

        return [
            'cantidad' => (int) $fila['cantidad'],
            'cantidad_anulaciones' => (int) $fila['cantidad_anulaciones'],
            'bruto' => (string) $fila['bruto'],
            'anulado' => (string) $fila['anulado'],
            'neto' => bcsub((string) $fila['bruto'], (string) $fila['anulado'], 2),
            'por_medio' => $porMedio,
        ];
    }

    /**
     * @param  array<string, mixed>  $fila
     * @param  list<array{codigo:string, nombre:string, orden:int}>  $medios
     */
    private function acumularBruto(array &$fila, string $medio, string $monto, int $cantidad): void
    {
        if (! isset($fila['por_medio'][$medio])) {
            $fila['por_medio'][$medio] = ['cantidad' => 0, 'bruto' => '0.00', 'anulado' => '0.00'];
        }

        $fila['cantidad'] += $cantidad;
        $fila['bruto'] = bcadd((string) $fila['bruto'], $monto, 2);
        $fila['por_medio'][$medio]['cantidad'] += $cantidad;
        $fila['por_medio'][$medio]['bruto'] = bcadd(
            (string) $fila['por_medio'][$medio]['bruto'],
            $monto,
            2,
        );
    }

    /**
     * @param  array<string, mixed>  $fila
     * @param  list<array{codigo:string, nombre:string, orden:int}>  $medios
     */
    private function acumularAnulado(array &$fila, string $medio, string $monto, int $cantidad): void
    {
        if (! isset($fila['por_medio'][$medio])) {
            $fila['por_medio'][$medio] = ['cantidad' => 0, 'bruto' => '0.00', 'anulado' => '0.00'];
        }

        $fila['cantidad_anulaciones'] += $cantidad;
        $fila['anulado'] = bcadd((string) $fila['anulado'], $monto, 2);
        $fila['por_medio'][$medio]['anulado'] = bcadd(
            (string) $fila['por_medio'][$medio]['anulado'],
            $monto,
            2,
        );
    }

    /**
     * @param  list<array{codigo:string, nombre:string, orden:int}>  $medios
     * @param  array<string, array<string, mixed>>  $porMedio
     */
    private function ensureMedio(array &$medios, array &$porMedio, string $codigo): string
    {
        foreach ($medios as $medio) {
            if ($medio['codigo'] === $codigo) {
                return $codigo;
            }
        }

        $medios[] = ['codigo' => $codigo, 'nombre' => $codigo, 'orden' => 999];
        $porMedio[$codigo] ??= ['cantidad' => 0, 'cantidad_anulaciones' => 0, 'bruto' => '0.00', 'anulado' => '0.00'];

        return $codigo;
    }

    /**
     * @param  list<BranchResumen|array<string, mixed>>  $sucursales
     * @return array<int, array{id:int, codigo:string, nombre:string}>
     */
    private function normalizarSucursales(array $sucursales): array
    {
        $normalizadas = [];

        foreach ($sucursales as $sucursal) {
            $fila = $sucursal instanceof BranchResumen
                ? $sucursal->toArray()
                : $sucursal;

            $id = (int) ($fila['id'] ?? 0);

            if ($id <= 0) {
                continue;
            }

            $normalizadas[$id] = [
                'id' => $id,
                'codigo' => (string) ($fila['codigo'] ?? 'S-'.$id),
                'nombre' => (string) ($fila['nombre'] ?? 'Sucursal '.$id),
            ];
        }

        return $normalizadas;
    }

    /**
     * @param  list<array{codigo:string, nombre:string, orden:int}>  $medios
     * @return list<array{codigo:string, nombre:string, orden:int}>
     */
    private function normalizarMedios(array $medios): array
    {
        if ($medios === []) {
            return [
                ['codigo' => 'efectivo', 'nombre' => 'Efectivo', 'orden' => 10],
                ['codigo' => 'qr', 'nombre' => 'QR', 'orden' => 20],
            ];
        }

        usort($medios, static fn (array $a, array $b): int => [$a['orden'], $a['codigo']] <=> [$b['orden'], $b['codigo']]);

        return array_values($medios);
    }

    /**
     * @return array<string, array{label:string, orden:int}>
     */
    private function conceptos(): array
    {
        $config = config('reportes.conceptos', []);

        if (! is_array($config) || $config === []) {
            return self::CONCEPTOS_DEFECTO;
        }

        foreach (self::CONCEPTOS_DEFECTO as $clave => $defecto) {
            $config[$clave] = array_merge($defecto, is_array($config[$clave] ?? null) ? $config[$clave] : []);
        }

        uasort($config, static fn (array $a, array $b): int => [$a['orden'] ?? 99, $a['label'] ?? ''] <=> [$b['orden'] ?? 99, $b['label'] ?? '']);

        return $config;
    }

    /**
     * @param  list<array<string, mixed>>  $entidades
     * @param  array<string, string>  $pagadoPorEntidad
     * @param  array<int, array{id:int, codigo:string, nombre:string}>  $sucursales
     * @param  array<string, array{label:string, orden:int}>  $conceptos
     * @return array<string, mixed>
     */
    private function calcularSaldos(
        array $entidades,
        array $pagadoPorEntidad,
        array $sucursales,
        array $conceptos,
    ): array {
        $items = [];
        $total = '0.00';
        $porConcepto = [];

        foreach ($entidades as $entidad) {
            $tipo = (string) $entidad['tipo_entidad'];
            $id = (int) $entidad['entidad_id'];
            $esperado = bcadd((string) $entidad['monto_esperado'], '0', 2);
            $pagado = bcadd((string) ($pagadoPorEntidad[$tipo.':'.$id] ?? '0.00'), '0', 2);
            $saldo = bcsub($esperado, $pagado, 2);

            if (bccomp($saldo, '0.00', 2) <= 0) {
                continue;
            }

            $sucursalId = (int) $entidad['sucursal_id'];
            $branch = $sucursales[$sucursalId] ?? [
                'id' => $sucursalId,
                'codigo' => 'S-'.$sucursalId,
                'nombre' => 'Sucursal '.$sucursalId,
            ];

            $items[] = [
                'tipo_entidad' => $tipo,
                'tipo_label' => (string) ($conceptos[$tipo]['label'] ?? ucfirst(str_replace('_', ' ', $tipo))),
                'entidad_id' => $id,
                'sucursal_id' => $sucursalId,
                'sucursal_codigo' => $branch['codigo'],
                'sucursal_nombre' => $branch['nombre'],
                'paciente_id' => (int) $entidad['paciente_id'],
                'paciente_nombre' => (string) $entidad['paciente_nombre'],
                'fecha_inicio' => (string) $entidad['fecha_inicio'],
                'monto_esperado' => $esperado,
                'pagado' => $pagado,
                'saldo' => $saldo,
                'estado' => (string) $entidad['estado'],
            ];

            $total = bcadd($total, $saldo, 2);
            $porConcepto[$tipo] ??= ['concepto' => $tipo, 'label' => (string) ($conceptos[$tipo]['label'] ?? $tipo), 'cantidad' => 0, 'monto' => '0.00'];
            $porConcepto[$tipo]['cantidad']++;
            $porConcepto[$tipo]['monto'] = bcadd($porConcepto[$tipo]['monto'], $saldo, 2);
        }

        usort($items, static function (array $a, array $b): int {
            $comparacion = bccomp((string) $b['saldo'], (string) $a['saldo'], 2);

            return $comparacion !== 0 ? $comparacion : $a['entidad_id'] <=> $b['entidad_id'];
        });

        $cantidad = count($items);

        return [
            'monto' => $total,
            'cantidad' => $cantidad,
            'por_concepto' => array_values($porConcepto),
            'items' => array_slice($items, 0, 20),
        ];
    }
}
