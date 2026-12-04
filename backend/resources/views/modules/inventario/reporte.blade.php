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
        .vacio { color: #6b7280; font-style: italic; padding: 8px; }
        .leyenda { margin-top: 10px; border-top: 1px dashed #9ca3af; padding-top: 5px; font-size: 6.8pt; color: #4b5563; }
        .ficha { width: 100%; border-collapse: collapse; margin-bottom: 8px; }
        .ficha td { border: 1px solid #e5e7eb; padding: 3px 5px; }
        .ficha .label { color: #6b7280; font-size: 6.8pt; }
    </style>
</head>
<body>
    @php($d = $vm->contenido)
    <table class="header">
        <tr>
            <td width="55%">
                <div class="centro">{{ $d['centro']['nombre'] ?? 'TalitaCumi' }}</div>
                <div class="muted">{{ $d['centro']['direccion'] ?? '' }}</div>
                @if (!empty($d['centro']['telefono']))
                    <div class="muted">Tel. {{ $d['centro']['telefono'] }}</div>
                @endif
            </td>
            <td width="45%">
                <div class="titulo">{{ $vm->titulo }}</div>
                <div class="muted">Generado: {{ $vm->generadoEn }} · {{ $vm->usuario }}</div>
            </td>
        </tr>
    </table>

    @if ($vm->tipo === 'articulos')
        <table class="resumen">
            <tr>
                <td><div class="label">Total</div><div class="valor">{{ (int) ($d['resumen']['total'] ?? 0) }}</div></td>
                <td><div class="label">Faltantes</div><div class="valor">{{ (int) ($d['resumen']['faltantes'] ?? 0) }}</div></td>
                <td><div class="label">Sin stock</div><div class="valor">{{ (int) ($d['resumen']['sin_stock'] ?? 0) }}</div></td>
                <td><div class="label">Dañados</div><div class="valor">{{ (int) ($d['resumen']['danados'] ?? 0) }}</div></td>
                <td><div class="label">De baja</div><div class="valor">{{ (int) ($d['resumen']['de_baja'] ?? 0) }}</div></td>
            </tr>
        </table>

        <table class="detalle">
            <thead>
            <tr>
                <th>Sucursal</th>
                <th>Categoría</th>
                <th>Artículo</th>
                <th>Descripción</th>
                <th class="num">Cantidad</th>
                <th>Unidad</th>
                <th>Estado</th>
                <th>Último conteo</th>
            </tr>
            </thead>
            <tbody>
            @forelse (($d['data'] ?? []) as $fila)
                <tr>
                    <td>{{ $fila['sucursal'] ?? '' }}<div class="muted">{{ $fila['sucursal_codigo'] ?? '' }}</div></td>
                    <td>{{ $fila['categoria'] ?? '' }}</td>
                    <td>{{ $fila['nombre'] ?? '' }}</td>
                    <td>{{ $fila['descripcion'] ?? '' }}</td>
                    <td class="num">{{ (int) ($fila['cantidad'] ?? 0) }}</td>
                    <td>{{ $fila['unidad'] ?? '' }}</td>
                    <td>{{ $fila['estado'] ?? '' }}</td>
                    <td>{{ $fila['ultimo_conteo'] ?? '—' }}</td>
                </tr>
            @empty
                <tr><td class="vacio" colspan="8">Sin resultados para los filtros seleccionados.</td></tr>
            @endforelse
            </tbody>
        </table>
    @else
        @php($articulo = $d['articulo'] ?? [])
        <table class="ficha">
            <tr>
                <td colspan="2"><strong>{{ $articulo['nombre'] ?? '' }}</strong></td>
                <td colspan="2">{{ $articulo['descripcion'] ?? '' }}</td>
            </tr>
            <tr>
                <td><span class="label">Sucursal</span><br>{{ $articulo['sucursal'] ?? '' }}</td>
                <td><span class="label">Categoría</span><br>{{ $articulo['categoria'] ?? '' }}</td>
                <td><span class="label">Cantidad vigente</span><br>{{ (int) ($articulo['cantidad'] ?? 0) }} {{ $articulo['unidad'] ?? '' }}</td>
                <td><span class="label">Estado</span><br>{{ $articulo['estado'] ?? '' }}</td>
            </tr>
        </table>

        <table class="detalle">
            <thead>
            <tr>
                <th>Fecha</th>
                <th>Tipo</th>
                <th class="num">Cantidad</th>
                <th>Estado</th>
                <th>Observaciones</th>
                <th>Motivo</th>
                <th>Usuario</th>
                <th>Registrado</th>
            </tr>
            </thead>
            <tbody>
            @forelse (($d['data'] ?? []) as $fila)
                <tr>
                    <td>{{ $fila['fecha'] ?? '' }}</td>
                    <td>{{ $fila['tipo'] ?? '' }}</td>
                    <td class="num">{{ (int) ($fila['cantidad'] ?? 0) }}</td>
                    <td>{{ $fila['estado'] ?? '' }}</td>
                    <td>{{ $fila['observaciones'] ?? '' }}</td>
                    <td>{{ $fila['motivo'] ?? '' }}</td>
                    <td>{{ $fila['usuario'] ?? '' }}</td>
                    <td>{{ $fila['registrado'] ?? '' }}</td>
                </tr>
            @empty
                <tr><td class="vacio" colspan="8">El artículo todavía no tiene conteos.</td></tr>
            @endforelse
            </tbody>
        </table>
    @endif

    <div class="leyenda">
        Inventario general solo por conteo. No se registran movimientos de entrada/salida ni valoración económica.
        Los conteos son inmutables: una corrección se registra con un nuevo conteo.
    </div>
</body>
</html>
