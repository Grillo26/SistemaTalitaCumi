<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <style>
        @page { margin: 14mm; }
        * { box-sizing: border-box; }
        body { font-family: "DejaVu Sans", sans-serif; font-size: 9pt; color: #1f2937; margin: 0; }
        .header { width: 100%; border-bottom: 1px solid #d1d5db; padding-bottom: 8px; margin-bottom: 10px; }
        .header td { vertical-align: top; }
        .centro { font-size: 13pt; font-weight: bold; }
        .muted { color: #6b7280; font-size: 8pt; }
        .titulo { font-size: 12pt; font-weight: bold; text-align: right; letter-spacing: .3px; }
        .subtitulo { text-align: right; margin-top: 3px; }
        .marca { border: 2px solid #92400e; color: #92400e; font-weight: bold; text-align: center; padding: 5px; margin: 8px 0; font-size: 11pt; letter-spacing: 1px; }
        .seccion { margin-top: 10px; }
        .seccion-titulo { font-size: 10pt; font-weight: bold; background: #f3f4f6; border: 1px solid #e5e7eb; padding: 4px 6px; }
        table { width: 100%; border-collapse: collapse; }
        .datos td { padding: 3px 5px; vertical-align: top; }
        .datos .label { color: #6b7280; width: 30%; }
        .detalle th { background: #f9fafb; border: 1px solid #e5e7eb; padding: 3px 5px; text-align: left; font-size: 8pt; }
        .detalle td { border: 1px solid #e5e7eb; padding: 3px 5px; vertical-align: top; }
        .num { text-align: right; white-space: nowrap; }
        .totales { margin-top: 8px; }
        .totales td { padding: 3px 6px; border-bottom: 1px solid #f3f4f6; }
        .totales .label { color: #4b5563; }
        .totales .valor { text-align: right; white-space: nowrap; }
        .destacado { font-weight: bold; font-size: 10pt; background: #f9fafb; }
        .negativo { color: #b91c1c; }
        .leyenda { margin-top: 14px; border-top: 1px dashed #9ca3af; padding-top: 6px; font-size: 8pt; text-align: center; }
        .firmas { margin-top: 34px; width: 100%; }
        .firmas td { width: 50%; text-align: center; font-size: 8pt; padding-top: 4px; }
        .firma-linea { border-top: 1px solid #9ca3af; margin: 0 18px 3px; }
        .vacio { color: #6b7280; font-style: italic; }
    </style>
</head>
<body>
    @php($c = $vm->contenido)
    @php($money = static fn (mixed $v): string => \App\Modules\Pagos\Support\Comprobantes\ComprobanteMoneyFormatter::formatear((string) $v))
    <table class="header">
        <tr>
            <td width="55%">
                <div class="centro">{{ $c['centro']['nombre'] ?? '' }}</div>
                <div class="muted">{{ $c['centro']['direccion'] ?? '' }}</div>
                @if(!empty($c['centro']['telefono']))
                    <div class="muted">Tel. {{ $c['centro']['telefono'] }}</div>
                @endif
            </td>
            <td width="45%">
                <div class="titulo">{{ $vm->titulo() }}</div>
                <div class="subtitulo">
                    <strong>{{ $c['sucursal']['nombre'] ?? '' }}</strong>
                    ({{ $c['sucursal']['codigo'] ?? '' }})
                </div>
                <div class="muted">Fecha de caja: {{ $c['fecha'] ?? '' }}</div>
                <div class="muted">Cierre versión {{ $c['version'] ?? '' }}</div>
            </td>
        </tr>
    </table>

    @if($vm->esReimpresion())
        <div class="marca">REIMPRESIÓN · {{ $vm->fechaReimpresion }}</div>
    @endif
    @if($vm->reemplazado)
        <div class="marca" style="border-color:#6b7280;color:#374151;">ACTA REEMPLAZADA POR UN CIERRE POSTERIOR</div>
    @endif

    <div class="seccion">
        <div class="seccion-titulo">Datos generales</div>
        <table class="datos">
            <tr>
                <td class="label">Sucursal</td>
                <td>{{ $c['sucursal']['nombre'] ?? '' }} ({{ $c['sucursal']['codigo'] ?? '' }})</td>
                <td class="label">Fecha</td>
                <td>{{ $c['fecha'] ?? '' }}</td>
            </tr>
            <tr>
                <td class="label">Apertura</td>
                <td>{{ $c['apertura']['usuario'] ?? '' }} · {{ $c['apertura']['fecha'] ?? '' }}</td>
                <td class="label">Cierre</td>
                <td>{{ $c['cierre']['usuario'] ?? '' }} · {{ $c['cierre']['fecha'] ?? '' }}</td>
            </tr>
            @if(!empty($c['reapertura']))
                <tr>
                    <td class="label">Reapertura</td>
                    <td colspan="3">
                        {{ $c['reapertura']['usuario'] ?? '' }} · {{ $c['reapertura']['fecha'] ?? '' }}
                        @if(!empty($c['reapertura']['motivo']))
                            <div class="muted">Motivo: {{ $c['reapertura']['motivo'] }}</div>
                        @endif
                    </td>
                </tr>
            @endif
        </table>
    </div>

    <div class="seccion">
        <div class="seccion-titulo">Totales de caja</div>
        <table class="totales">
            <tr>
                <td class="label">Fondo inicial en efectivo</td>
                <td class="valor">{{ $money($c['monto_inicial'] ?? '0.00') }}</td>
            </tr>
            <tr>
                <td class="label">Pagos en efectivo (bruto)</td>
                <td class="valor">{{ $money($c['totales']['efectivo_bruto'] ?? '0.00') }}</td>
            </tr>
            <tr>
                <td class="label">Anulaciones en efectivo (imputadas a esta caja)</td>
                <td class="valor">- {{ $money($c['totales']['efectivo_anulado'] ?? '0.00') }}</td>
            </tr>
            @if(bccomp((string) ($c['totales']['efectivo_ajustes'] ?? '0.00'), '0.00', 2) !== 0)
                <tr>
                    <td class="label">Incluye ajustes por anulación de días cerrados</td>
                    <td class="valor">- {{ $money($c['totales']['efectivo_ajustes'] ?? '0.00') }}</td>
                </tr>
            @endif
            <tr>
                <td class="label">Efectivo neto</td>
                <td class="valor">{{ $money($c['totales']['efectivo_neto'] ?? '0.00') }}</td>
            </tr>
            <tr>
                <td class="label">Pagos por QR (bruto)</td>
                <td class="valor">{{ $money($c['totales']['qr_bruto'] ?? '0.00') }}</td>
            </tr>
            <tr>
                <td class="label">Anulaciones por QR (imputadas a esta caja)</td>
                <td class="valor">- {{ $money($c['totales']['qr_anulado'] ?? '0.00') }}</td>
            </tr>
            @if(bccomp((string) ($c['totales']['qr_ajustes'] ?? '0.00'), '0.00', 2) !== 0)
                <tr>
                    <td class="label">Incluye ajustes por anulación de días cerrados</td>
                    <td class="valor">- {{ $money($c['totales']['qr_ajustes'] ?? '0.00') }}</td>
                </tr>
            @endif
            <tr>
                <td class="label">QR neto (no entra en el efectivo esperado)</td>
                <td class="valor">{{ $money($c['totales']['qr_neto'] ?? '0.00') }}</td>
            </tr>
            <tr>
                <td class="label">Gastos menores</td>
                <td class="valor">- {{ $money($c['totales']['gastos_total'] ?? '0.00') }}</td>
            </tr>
            <tr class="destacado">
                <td class="label">Efectivo esperado</td>
                <td class="valor">{{ $money($c['totales']['esperado_efectivo'] ?? '0.00') }}</td>
            </tr>
            <tr class="destacado">
                <td class="label">Efectivo contado</td>
                <td class="valor">{{ $money($c['monto_contado'] ?? '0.00') }}</td>
            </tr>
            <tr class="destacado">
                <td class="label">Diferencia</td>
                <td class="valor {{ bccomp((string) ($c['diferencia'] ?? '0.00'), '0.00', 2) < 0 ? 'negativo' : '' }}">
                    {{ $money($c['diferencia'] ?? '0.00') }}
                </td>
            </tr>
        </table>
    </div>

    <div class="seccion">
        <div class="seccion-titulo">Pagos del día</div>
        <table class="detalle">
            <thead>
                <tr>
                    <th>Número</th>
                    <th>Medio</th>
                    <th class="num">Monto</th>
                    <th>Estado</th>
                    <th>Referencia</th>
                </tr>
            </thead>
            <tbody>
                @forelse($c['pagos'] ?? [] as $pago)
                    <tr>
                        <td>{{ $pago['numero'] ?? '' }}</td>
                        <td>{{ $pago['medio'] ?? '' }}</td>
                        <td class="num">{{ $money($pago['monto'] ?? '0.00') }}</td>
                        <td>{{ $pago['estado'] ?? '' }}</td>
                        <td>{{ $pago['referencia'] ?? '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="vacio">Sin pagos registrados en el día.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if(!empty($c['ajustes_anulacion']))
        <div class="seccion">
            <div class="seccion-titulo">Ajustes por anulación imputados a esta caja</div>
            <table class="detalle">
                <thead>
                    <tr>
                        <th>Número</th>
                        <th>Fecha de pago</th>
                        <th>Medio</th>
                        <th class="num">Monto</th>
                        <th>Motivo</th>
                        <th>Usuario</th>
                        <th>Anulado</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($c['ajustes_anulacion'] as $ajuste)
                        <tr>
                            <td>{{ $ajuste['numero'] ?? '' }}</td>
                            <td>{{ $ajuste['fecha_pago'] ?? '' }}</td>
                            <td>{{ $ajuste['medio'] ?? '' }}</td>
                            <td class="num">{{ $money($ajuste['monto'] ?? '0.00') }}</td>
                            <td>{{ $ajuste['motivo'] ?? '' }}</td>
                            <td>{{ $ajuste['usuario'] ?? '' }}</td>
                            <td>{{ $ajuste['anulado_en'] ?? '' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    <div class="seccion">
        <div class="seccion-titulo">Gastos menores</div>
        <table class="detalle">
            <thead>
                <tr>
                    <th>Motivo</th>
                    <th>Detalle</th>
                    <th class="num">Monto</th>
                    <th>Estado</th>
                    <th>Comprobante</th>
                </tr>
            </thead>
            <tbody>
                @forelse($c['gastos'] ?? [] as $gasto)
                    <tr>
                        <td>{{ $gasto['motivo_codigo'] ?? '' }}</td>
                        <td>{{ $gasto['motivo'] ?? '' }}</td>
                        <td class="num">{{ $money($gasto['monto'] ?? '0.00') }}</td>
                        <td>
                            {{ $gasto['estado'] ?? '' }}
                            @if(!empty($gasto['motivo_anulacion']))
                                <div class="muted">{{ $gasto['motivo_anulacion'] }}</div>
                            @endif
                        </td>
                        <td>{{ $gasto['comprobante'] ?? 'Sin respaldo' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="vacio">Sin gastos registrados.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if(!empty($c['cierre']['observaciones']))
        <div class="seccion">
            <div class="seccion-titulo">Observaciones del cierre</div>
            <div style="border:1px solid #e5e7eb; padding:6px;">{{ $c['cierre']['observaciones'] }}</div>
        </div>
    @endif

    <div class="leyenda">{{ $c['leyenda_no_factura'] ?? '' }}</div>

    <table class="firmas">
        <tr>
            <td><div class="firma-linea"></div>Responsable de caja</td>
            <td><div class="firma-linea"></div>Administración</td>
        </tr>
    </table>
</body>
</html>
