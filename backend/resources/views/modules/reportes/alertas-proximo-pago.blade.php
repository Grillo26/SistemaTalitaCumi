<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <style>
        @page { margin: 10mm; }
        * { box-sizing: border-box; }
        body { font-family: "DejaVu Sans", sans-serif; font-size: 7.6pt; color: #1f2937; margin: 0; }
        .header { width: 100%; border-bottom: 1px solid #d1d5db; padding-bottom: 7px; margin-bottom: 9px; }
        .header td { vertical-align: top; }
        .centro { font-size: 12pt; font-weight: bold; }
        .muted { color: #6b7280; font-size: 7pt; }
        .titulo { font-size: 12pt; font-weight: bold; text-align: right; }
        .subtitulo { text-align: right; margin-top: 3px; }
        .resumen { width: 100%; border-collapse: collapse; margin-bottom: 8px; }
        .resumen td { border: 1px solid #e5e7eb; padding: 4px 5px; }
        .resumen .label { color: #6b7280; font-size: 6.8pt; }
        .resumen .valor { font-weight: bold; font-size: 9pt; }
        table.detalle { width: 100%; border-collapse: collapse; }
        .detalle th { background: #f3f4f6; border: 1px solid #e5e7eb; padding: 3px 4px; text-align: left; font-size: 6.7pt; }
        .detalle td { border: 1px solid #e5e7eb; padding: 3px 4px; vertical-align: top; }
        .num { text-align: right; white-space: nowrap; }
        .estado-vencida { color: #b91c1c; font-weight: bold; }
        .estado-por_vencer { color: #b45309; font-weight: bold; }
        .estado-saldo_pendiente { color: #1d4ed8; font-weight: bold; }
        .atendida { color: #6b7280; }
        .vacio { color: #6b7280; font-style: italic; padding: 8px; }
        .leyenda { margin-top: 10px; border-top: 1px dashed #9ca3af; padding-top: 5px; font-size: 6.8pt; color: #4b5563; }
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
                <div class="centro">{{ $d['centro']['nombre'] ?? 'TalitaCumi' }}</div>
                <div class="muted">{{ $d['centro']['direccion'] ?? '' }}</div>
                @if (!empty($d['centro']['telefono']))
                    <div class="muted">Tel. {{ $d['centro']['telefono'] }}</div>
                @endif
                <div class="muted">{{ $d['moneda'] ?? 'BOB' }}</div>
            </td>
            <td width="45%">
                <div class="titulo">{{ $vm->titulo }}</div>
                <div class="subtitulo"><strong>Ventana: {{ (int) ($d['ventana_dias'] ?? 0) }} días</strong></div>
                <div class="muted">Corte: {{ $d['hoy'] ?? '' }}</div>
                <div class="muted">Generado: {{ $vm->generadoEn }} · {{ $vm->usuario }}</div>
            </td>
        </tr>
    </table>

    <table class="resumen">
        <tr>
            <td><div class="label">Total</div><div class="valor">{{ (int) ($d['resumen']['total'] ?? 0) }}</div></td>
            <td><div class="label">Vencidas</div><div class="valor">{{ (int) ($d['resumen']['vencidas'] ?? 0) }}</div></td>
            <td><div class="label">Por vencer</div><div class="valor">{{ (int) ($d['resumen']['por_vencer'] ?? 0) }}</div></td>
            <td><div class="label">Saldo pendiente</div><div class="valor">{{ (int) ($d['resumen']['saldo_pendiente'] ?? 0) }}</div></td>
            <td><div class="label">Cuotas</div><div class="valor">{{ (int) ($d['resumen']['cuotas'] ?? 0) }}</div></td>
            <td><div class="label">Atendidas</div><div class="valor">{{ (int) ($d['resumen']['atendidas'] ?? 0) }}</div></td>
            <td><div class="label">Saldo total</div><div class="valor">{{ $money($d['resumen']['saldo_total'] ?? '0.00') }}</div></td>
        </tr>
    </table>

    <table class="detalle">
        <thead>
        <tr>
            <th>Sucursal</th>
            <th>Tipo</th>
            <th>Paciente</th>
            <th>Tutor / teléfono</th>
            <th>Concepto / referencia</th>
            <th>Fecha</th>
            <th class="num">Días</th>
            <th>Estado</th>
            <th class="num">Monto</th>
            <th class="num">Pagado</th>
            <th class="num">Saldo</th>
        </tr>
        </thead>
        <tbody>
        @forelse (($d['data'] ?? []) as $fila)
            <tr>
                <td>{{ $fila['sucursal']['nombre'] ?? '' }}</td>
                <td>{{ $fila['tipo_alerta_label'] ?? '' }}</td>
                <td>
                    {{ $fila['paciente']['nombre_completo'] ?? '' }}
                    @if (!empty($fila['paciente']['codigo']))
                        <div class="muted">{{ $fila['paciente']['codigo'] }}</div>
                    @endif
                </td>
                <td>
                    {{ $fila['tutor']['nombre_completo'] ?? '' }}
                    <div class="muted">
                        {{ $fila['tutor']['telefono'] ?? $fila['tutor']['telefono_enmascarado'] ?? 'Sin teléfono' }}
                    </div>
                </td>
                <td>
                    {{ $fila['concepto'] ?? '' }}
                    <div class="muted">{{ $fila['referencia'] ?? '' }}</div>
                </td>
                <td>{{ $fila['fecha_referencia'] ?? '' }}</td>
                <td class="num">{{ (int) ($fila['dias'] ?? 0) }}</td>
                <td class="estado-{{ $fila['estado'] ?? '' }}">
                    {{ $fila['estado_label'] ?? '' }}
                    @if (!empty($fila['atendida']))
                        <div class="muted atendida">Atendida</div>
                    @endif
                </td>
                <td class="num">{{ $money($fila['monto'] ?? '0.00') }}</td>
                <td class="num">{{ $money($fila['pagado'] ?? '0.00') }}</td>
                <td class="num">{{ $money($fila['saldo'] ?? '0.00') }}</td>
            </tr>
        @empty
            <tr><td class="vacio" colspan="11">Sin alertas para los filtros seleccionados.</td></tr>
        @endforelse
        </tbody>
    </table>

    <div class="leyenda">
        Las alertas se calculan al momento de generar el reporte. Las atendidas solo se incluyen si se solicitó expresamente.
        El teléfono se muestra completo únicamente con permiso sobre el contacto del tutor.
    </div>
</body>
</html>
