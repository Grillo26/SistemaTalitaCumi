<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <style>
        @page { margin: 9mm; }
        * { box-sizing: border-box; }
        body { font-family: "DejaVu Sans", sans-serif; font-size: 7.1pt; color: #1f2937; margin: 0; }
        .header { width: 100%; border-bottom: 1px solid #d1d5db; padding-bottom: 7px; margin-bottom: 8px; }
        .header td { vertical-align: top; }
        .centro { font-size: 12pt; font-weight: bold; }
        .muted { color: #6b7280; font-size: 6.6pt; }
        .titulo { font-size: 12pt; font-weight: bold; text-align: right; }
        .subtitulo { text-align: right; margin-top: 3px; }
        .resumen { width: 100%; border-collapse: collapse; margin-bottom: 8px; }
        .resumen td { border: 1px solid #e5e7eb; padding: 4px 5px; }
        .resumen .label { color: #6b7280; font-size: 6.4pt; }
        .resumen .valor { font-weight: bold; font-size: 8.6pt; }
        table.detalle { width: 100%; border-collapse: collapse; }
        .detalle th { background: #f3f4f6; border: 1px solid #e5e7eb; padding: 3px 4px; text-align: left; font-size: 6.3pt; }
        .detalle td { border: 1px solid #e5e7eb; padding: 3px 4px; vertical-align: top; }
        .num { text-align: right; white-space: nowrap; }
        .vacio { color: #6b7280; font-style: italic; padding: 8px; }
        .leyenda { margin-top: 9px; border-top: 1px dashed #9ca3af; padding-top: 5px; font-size: 6.4pt; color: #4b5563; }
        .positivo { color: #047857; }
        .negativo { color: #b91c1c; }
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
            <td width="52%">
                <div class="centro">{{ $d['centro']['nombre'] ?? 'TalitaCumi' }}</div>
                <div class="muted">{{ $d['centro']['direccion'] ?? '' }}</div>
                @if (!empty($d['centro']['telefono']))
                    <div class="muted">Tel. {{ $d['centro']['telefono'] }}</div>
                @endif
                <div class="muted">{{ $d['moneda'] ?? 'BOB' }}</div>
            </td>
            <td width="48%">
                <div class="titulo">{{ $vm->titulo }}</div>
                <div class="subtitulo"><strong>{{ $d['agrupacion_label'] ?? '' }}</strong></div>
                <div class="muted">
                    {{ $d['periodo']['desde'] ?? '' }} a {{ $d['periodo']['hasta'] ?? '' }}
                    @if (!empty($d['comparacion']))
                        · vs. {{ $d['comparacion']['desde'] }} a {{ $d['comparacion']['hasta'] }}
                    @endif
                </div>
                <div class="muted">Generado: {{ $vm->generadoEn }} · {{ $vm->usuario }}</div>
            </td>
        </tr>
    </table>

    <table class="resumen">
        <tr>
            <td><div class="label">Ingresos netos</div><div class="valor">{{ $money($d['resumen']['ingresos_netos'] ?? '0.00') }}</div></td>
            <td><div class="label">Anulaciones</div><div class="valor">{{ $money($d['resumen']['anulaciones'] ?? '0.00') }}</div></td>
            <td><div class="label">Inscripciones</div><div class="valor">{{ (int) ($d['resumen']['inscripciones'] ?? 0) }}</div></td>
            <td><div class="label">Sesiones programadas</div><div class="valor">{{ (int) ($d['resumen']['sesiones_programadas'] ?? 0) }}</div></td>
            <td><div class="label">Atendidas</div><div class="valor">{{ (int) ($d['resumen']['sesiones_atendidas'] ?? 0) }}</div></td>
            <td><div class="label">Faltadas</div><div class="valor">{{ (int) ($d['resumen']['sesiones_faltadas'] ?? 0) }}</div></td>
            <td><div class="label">% asistencia</div><div class="valor">{{ number_format((float) ($d['resumen']['porcentaje_asistencia'] ?? 0), 2, ',', '.') }}%</div></td>
        </tr>
    </table>

    <table class="detalle">
        <thead>
        <tr>
            <th>{{ $d['agrupacion_label'] ?? 'Dimensión' }}</th>
            <th class="num">Ingresos brutos</th>
            <th class="num">Anulaciones</th>
            <th class="num">Ingresos netos</th>
            <th class="num">Inscripciones</th>
            <th class="num">Programadas</th>
            <th class="num">Atendidas</th>
            <th class="num">Faltadas</th>
            <th class="num">Canceladas</th>
            <th class="num">% asistencia</th>
            @if (!empty($d['comparacion']))
                <th class="num">Neto anterior</th>
                <th class="num">Var. neta</th>
                <th class="num">Var. %</th>
            @endif
        </tr>
        </thead>
        <tbody>
        @forelse (($d['filas'] ?? []) as $fila)
            <tr>
                <td>{{ $fila['etiqueta'] ?? '' }}</td>
                <td class="num">{{ $money($fila['ingresos_brutos'] ?? '0.00') }}</td>
                <td class="num">{{ $money($fila['anulaciones'] ?? '0.00') }}</td>
                <td class="num">{{ $money($fila['ingresos_netos'] ?? '0.00') }}</td>
                <td class="num">{{ (int) ($fila['inscripciones'] ?? 0) }}</td>
                <td class="num">{{ (int) ($fila['sesiones_programadas'] ?? 0) }}</td>
                <td class="num">{{ (int) ($fila['sesiones_atendidas'] ?? 0) }}</td>
                <td class="num">{{ (int) ($fila['sesiones_faltadas'] ?? 0) }}</td>
                <td class="num">{{ (int) ($fila['sesiones_canceladas'] ?? 0) }}</td>
                <td class="num">{{ number_format((float) ($fila['porcentaje_asistencia'] ?? 0), 2, ',', '.') }}%</td>
                @if (!empty($d['comparacion']))
                    @php($anterior = $fila['comparacion']['anterior'] ?? [])
                    @php($var = $fila['comparacion']['variacion']['ingresos_netos'] ?? [])
                    <td class="num">{{ $money($anterior['ingresos_netos'] ?? '0.00') }}</td>
                    <td class="num {{ bccomp((string) ($var['absoluta'] ?? '0.00'), '0.00', 2) < 0 ? 'negativo' : 'positivo' }}">
                        {{ $money($var['absoluta'] ?? '0.00') }}
                    </td>
                    <td class="num">
                        {{ isset($var['porcentaje']) ? number_format((float) $var['porcentaje'], 2, ',', '.').'%' : '—' }}
                    </td>
                @endif
            </tr>
        @empty
            <tr><td class="vacio" colspan="{{ !empty($d['comparacion']) ? 13 : 10 }}">Sin datos para los filtros seleccionados.</td></tr>
        @endforelse
        </tbody>
    </table>

    <div class="leyenda">
        Ingresos: brutos por fecha de pago y anulaciones por fecha de anulación, igual que el reporte de ingresos.
        Los ingresos por profesional solo se atribuyen a paquetes con profesional asignado.
        Los reportes no incluyen datos clínicos ni resultados de evaluaciones.
    </div>
</body>
</html>
