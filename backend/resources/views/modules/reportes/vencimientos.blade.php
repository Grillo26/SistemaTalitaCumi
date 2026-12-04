<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <style>
        @page { margin: 10mm; }
        * { box-sizing: border-box; }
        body { font-family: "DejaVu Sans", sans-serif; font-size: 7.5pt; color: #1f2937; margin: 0; }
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
        .detalle th { background: #f3f4f6; border: 1px solid #e5e7eb; padding: 3px 4px; text-align: left; font-size: 6.6pt; }
        .detalle td { border: 1px solid #e5e7eb; padding: 3px 4px; vertical-align: top; }
        .num { text-align: right; white-space: nowrap; }
        .vencida { color: #b91c1c; font-weight: bold; }
        .por_vencer { color: #b45309; font-weight: bold; }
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
            <td><div class="label">Renovadas</div><div class="valor">{{ (int) ($d['resumen']['vencidas_renovadas'] ?? 0) }}</div></td>
            <td><div class="label">No renovadas</div><div class="valor">{{ (int) ($d['resumen']['vencidas_no_renovadas'] ?? 0) }}</div></td>
            <td><div class="label">Por vencer</div><div class="valor">{{ (int) ($d['resumen']['por_vencer'] ?? 0) }}</div></td>
        </tr>
    </table>

    <table class="detalle">
        <thead>
        <tr>
            <th>Sucursal</th>
            <th>Tipo</th>
            <th>Paciente / tutor</th>
            <th>Área / servicio</th>
            <th>Sala / profesional</th>
            <th>Inicio</th>
            <th>Fin</th>
            <th class="num">Días</th>
            <th>Estado</th>
            <th class="num">Monto</th>
        </tr>
        </thead>
        <tbody>
        @forelse (($d['data'] ?? []) as $fila)
            <tr>
                <td>{{ $fila['sucursal']['nombre'] ?? '' }}</td>
                <td>{{ $fila['tipo_entidad_label'] ?? '' }}</td>
                <td>
                    {{ $fila['paciente']['nombre_completo'] ?? '' }}
                    <div class="muted">{{ $fila['paciente']['codigo'] ?? '' }}</div>
                    <div class="muted">{{ $fila['tutor']['nombre_completo'] ?? '' }}</div>
                </td>
                <td>
                    {{ $fila['area']['nombre'] ?? '—' }}
                    <div class="muted">{{ $fila['servicio']['nombre'] ?? '' }}</div>
                </td>
                <td>
                    {{ $fila['sala']['nombre'] ?? $fila['profesional']['nombre_completo'] ?? '—' }}
                </td>
                <td>{{ $fila['fecha_inicio'] ?? '' }}</td>
                <td>{{ $fila['fecha_fin'] ?? '' }}</td>
                <td class="num">{{ (int) ($fila['dias'] ?? 0) }}</td>
                <td class="{{ $fila['estado'] ?? '' }}">
                    {{ $fila['estado_label'] ?? '' }}
                    @if (!empty($fila['retirada']))
                        <div class="muted">Retirada</div>
                    @elseif (!empty($fila['en_pausa']))
                        <div class="muted">En pausa</div>
                    @endif
                </td>
                <td class="num">{{ $money($fila['monto_esperado'] ?? '0.00') }}</td>
            </tr>
        @empty
            <tr><td class="vacio" colspan="10">Sin resultados para los filtros seleccionados.</td></tr>
        @endforelse
        </tbody>
    </table>

    <div class="leyenda">
        Vencidas: fecha de fin anterior a hoy. Por vencer: dentro de la ventana configurada.
        Los vencidos renovados y no renovados se distinguen por su estado. Las entidades
        retiradas solo aparecen si se solicitó expresamente.
    </div>
</body>
</html>
