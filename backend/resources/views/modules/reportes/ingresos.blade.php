<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <style>
        @page { margin: 13mm; }
        * { box-sizing: border-box; }
        body { font-family: "DejaVu Sans", sans-serif; font-size: 8.5pt; color: #1f2937; margin: 0; }
        .header { width: 100%; border-bottom: 1px solid #d1d5db; padding-bottom: 8px; margin-bottom: 10px; }
        .header td { vertical-align: top; }
        .centro { font-size: 13pt; font-weight: bold; }
        .muted { color: #6b7280; font-size: 7.5pt; }
        .titulo { font-size: 12pt; font-weight: bold; text-align: right; letter-spacing: .3px; }
        .subtitulo { text-align: right; margin-top: 3px; }
        .seccion { margin-top: 10px; }
        .seccion-titulo { font-size: 9.5pt; font-weight: bold; background: #f3f4f6; border: 1px solid #e5e7eb; padding: 4px 6px; }
        table { width: 100%; border-collapse: collapse; }
        .datos td { padding: 2px 5px; vertical-align: top; }
        .datos .label { color: #6b7280; width: 23%; }
        .detalle th { background: #f9fafb; border: 1px solid #e5e7eb; padding: 3px 5px; text-align: left; font-size: 7.5pt; }
        .detalle td { border: 1px solid #e5e7eb; padding: 3px 5px; vertical-align: top; }
        .num { text-align: right; white-space: nowrap; }
        .destacado { font-weight: bold; background: #f9fafb; }
        .negativo { color: #b91c1c; }
        .positivo { color: #047857; }
        .leyenda { margin-top: 12px; border-top: 1px dashed #9ca3af; padding-top: 6px; font-size: 7.5pt; color: #4b5563; }
        .vacio { color: #6b7280; font-style: italic; }
        .marca { border: 1px solid #92400e; color: #92400e; font-weight: bold; text-align: center; padding: 4px; margin: 6px 0; font-size: 9pt; }
    </style>
</head>
<body>
    @php($d = $vm->contenido)
    @php($money = static function (mixed $valor) use ($d): string {
        $normalizado = bcadd((string) $valor, '0', 2);
        [$entero, $decimales] = array_pad(explode('.', $normalizado, 2), 2, '00');
        $entero = preg_replace('/\B(?=(\d{3})+(?!\d))/', '.', $entero) ?? $entero;
        return ($d['moneda_simbolo'] ?? 'Bs').' '.$entero.','.substr(str_pad($decimales, 2, '0'), 0, 2);
    })
    <table class="header">
        <tr>
            <td width="55%">
                <div class="centro">{{ $d['centro']['nombre'] ?? '' }}</div>
                <div class="muted">{{ $d['centro']['direccion'] ?? '' }}</div>
                @if (!empty($d['centro']['telefono']))
                    <div class="muted">Tel. {{ $d['centro']['telefono'] }}</div>
                @endif
                <div class="muted">{{ $d['moneda'] ?? 'BOB' }}</div>
            </td>
            <td width="45%">
                <div class="titulo">{{ $vm->titulo }}</div>
                <div class="subtitulo"><strong>{{ $d['periodo']['etiqueta'] ?? '' }}</strong></div>
                <div class="muted">
                    @if (!empty($d['consolidado']))
                        Consolidado de sucursales
                    @else
                        @foreach (($d['sucursales'] ?? []) as $sucursal)
                            {{ $sucursal['nombre'] }} ({{ $sucursal['codigo'] }})@if (!$loop->last) · @endif
                        @endforeach
                    @endif
                </div>
                <div class="muted">Generado: {{ $vm->generadoEn }} · {{ $vm->usuario }}</div>
            </td>
        </tr>
    </table>

    @if (!($d['resumen']['ventas_materiales']['disponible'] ?? false))
        <div class="marca">VENTAS DE MATERIALES: NO DISPONIBLE HASTA EL MÓDULO 10.3</div>
    @endif

    <div class="seccion">
        <div class="seccion-titulo">Resumen de ingresos</div>
        <table class="datos">
            <tr>
                <td class="label">Ingresos brutos</td>
                <td>{{ $money($d['resumen']['bruto'] ?? '0.00') }}</td>
                <td class="label">Anulaciones</td>
                <td>{{ $money($d['resumen']['anulado'] ?? '0.00') }}</td>
                <td class="label">Ingresos netos</td>
                <td class="destacado {{ bccomp((string) ($d['resumen']['neto'] ?? '0.00'), '0.00', 2) < 0 ? 'negativo' : '' }}">
                    {{ $money($d['resumen']['neto'] ?? '0.00') }}
                </td>
            </tr>
            <tr>
                <td class="label">Pagos registrados</td>
                <td>{{ (int) ($d['resumen']['pagos_cantidad'] ?? 0) }}</td>
                <td class="label">Pagos anulados</td>
                <td>{{ (int) ($d['resumen']['pagos_anulados_cantidad'] ?? 0) }}</td>
                <td class="label">Saldo pendiente</td>
                <td>{{ $money($d['resumen']['saldos_pendientes']['monto'] ?? '0.00') }}
                    ({{ (int) ($d['resumen']['saldos_pendientes']['cantidad'] ?? 0) }})
                </td>
            </tr>
        </table>
    </div>

    <div class="seccion">
        <div class="seccion-titulo">Totales por medio de pago</div>
        <table class="detalle">
            <thead>
            <tr>
                <th>Medio</th>
                <th class="num">Pagos</th>
                <th class="num">Bruto</th>
                <th class="num">Anulado</th>
                <th class="num">Neto</th>
            </tr>
            </thead>
            <tbody>
            @foreach (($d['resumen']['por_medio'] ?? []) as $medio)
                <tr>
                    <td>{{ $medio['nombre'] }}</td>
                    <td class="num">{{ (int) $medio['cantidad'] }}</td>
                    <td class="num">{{ $money($medio['bruto']) }}</td>
                    <td class="num">{{ $money($medio['anulado']) }}</td>
                    <td class="num">{{ $money($medio['neto']) }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>

    <div class="seccion">
        <div class="seccion-titulo">Ingresos por concepto</div>
        <table class="detalle">
            <thead>
            <tr>
                <th>Concepto</th>
                <th class="num">Pagos</th>
                @foreach (($d['medios'] ?? []) as $medio)
                    <th class="num">{{ $medio['nombre'] }}</th>
                @endforeach
                <th class="num">Bruto</th>
                <th class="num">Anulado</th>
                <th class="num">Neto</th>
            </tr>
            </thead>
            <tbody>
            @foreach (($d['por_concepto'] ?? []) as $concepto)
                <tr>
                    <td>{{ $concepto['label'] }}</td>
                    <td class="num">{{ (int) $concepto['cantidad'] }}</td>
                    @foreach (($d['medios'] ?? []) as $medio)
                        <td class="num">{{ $money($concepto['por_medio'][$medio['codigo']]['neto'] ?? '0.00') }}</td>
                    @endforeach
                    <td class="num">{{ $money($concepto['bruto']) }}</td>
                    <td class="num">{{ $money($concepto['anulado']) }}</td>
                    <td class="num">{{ $money($concepto['neto']) }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>

    @if (count($d['por_dia'] ?? []) > 1)
        <div class="seccion">
            <div class="seccion-titulo">Desglose diario</div>
            <table class="detalle">
                <thead>
                <tr>
                    <th>Fecha</th>
                    <th class="num">Pagos</th>
                    @foreach (($d['medios'] ?? []) as $medio)
                        <th class="num">{{ $medio['nombre'] }}</th>
                    @endforeach
                    <th class="num">Bruto</th>
                    <th class="num">Anulado</th>
                    <th class="num">Neto</th>
                </tr>
                </thead>
                <tbody>
                @foreach (($d['por_dia'] ?? []) as $dia)
                    <tr>
                        <td>{{ $dia['fecha'] }}</td>
                        <td class="num">{{ (int) $dia['cantidad'] }}</td>
                        @foreach (($d['medios'] ?? []) as $medio)
                            <td class="num">{{ $money($dia['por_medio'][$medio['codigo']]['neto'] ?? '0.00') }}</td>
                        @endforeach
                        <td class="num">{{ $money($dia['bruto']) }}</td>
                        <td class="num">{{ $money($dia['anulado']) }}</td>
                        <td class="num">{{ $money($dia['neto']) }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    @endif

    @if (!empty($d['por_sucursal']))
        <div class="seccion">
            <div class="seccion-titulo">Consolidado por sucursal</div>
            <table class="detalle">
                <thead>
                <tr>
                    <th>Sucursal</th>
                    <th class="num">Pagos</th>
                    <th class="num">Bruto</th>
                    <th class="num">Anulado</th>
                    <th class="num">Neto</th>
                </tr>
                </thead>
                <tbody>
                @foreach ($d['por_sucursal'] as $sucursal)
                    <tr>
                        <td>{{ $sucursal['nombre'] }} ({{ $sucursal['codigo'] }})</td>
                        <td class="num">{{ (int) $sucursal['resumen']['cantidad'] }}</td>
                        <td class="num">{{ $money($sucursal['resumen']['bruto']) }}</td>
                        <td class="num">{{ $money($sucursal['resumen']['anulado']) }}</td>
                        <td class="num">{{ $money($sucursal['resumen']['neto']) }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    @endif

    <div class="seccion">
        <div class="seccion-titulo">Anulaciones del período</div>
        @if (($d['anulaciones']['cantidad'] ?? 0) === 0)
            <div class="vacio">No se registraron anulaciones en el período.</div>
        @else
            <table class="detalle">
                <thead>
                <tr>
                    <th>Motivo</th>
                    <th class="num">Cantidad</th>
                    <th class="num">Monto</th>
                </tr>
                </thead>
                <tbody>
                @foreach (($d['anulaciones']['por_motivo'] ?? []) as $motivo)
                    <tr>
                        <td>{{ $motivo['motivo_nombre'] }}</td>
                        <td class="num">{{ (int) $motivo['cantidad'] }}</td>
                        <td class="num">{{ $money($motivo['monto']) }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        @endif
    </div>

    <div class="seccion">
        <div class="seccion-titulo">Saldos pendientes generados en el período</div>
        @if (($d['saldos_pendientes']['cantidad'] ?? 0) === 0)
            <div class="vacio">No hay saldos pendientes generados en el período.</div>
        @else
            <table class="detalle">
                <thead>
                <tr>
                    <th>Sucursal</th>
                    <th>Paciente</th>
                    <th>Concepto</th>
                    <th>Inicio</th>
                    <th class="num">Esperado</th>
                    <th class="num">Pagado</th>
                    <th class="num">Saldo</th>
                </tr>
                </thead>
                <tbody>
                @foreach (($d['saldos_pendientes']['items'] ?? []) as $item)
                    <tr>
                        <td>{{ $item['sucursal_nombre'] }}</td>
                        <td>{{ $item['paciente_nombre'] }}</td>
                        <td>{{ $item['tipo_label'] }}</td>
                        <td>{{ $item['fecha_inicio'] }}</td>
                        <td class="num">{{ $money($item['monto_esperado']) }}</td>
                        <td class="num">{{ $money($item['pagado']) }}</td>
                        <td class="num">{{ $money($item['saldo']) }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
            @if (($d['saldos_pendientes']['cantidad'] ?? 0) > count($d['saldos_pendientes']['items'] ?? []))
                <div class="muted" style="margin-top:4px;">
                    Se muestran los primeros {{ count($d['saldos_pendientes']['items'] ?? []) }} casos de
                    {{ (int) $d['saldos_pendientes']['cantidad'] }}. El total pendiente es
                    {{ $money($d['saldos_pendientes']['monto']) }}.
                </div>
            @endif
        @endif
    </div>

    <div class="leyenda">
        Los saldos pendientes son informativos y no se descuentan de los ingresos. Este reporte no incluye
        gastos de caja. Las anulaciones se imputan por la fecha en que fueron registradas.
    </div>
</body>
</html>
