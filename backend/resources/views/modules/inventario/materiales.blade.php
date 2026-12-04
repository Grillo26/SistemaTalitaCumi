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
        .alerta { color: #b45309; font-weight: bold; }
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
                @if (!empty($d['sucursal']['nombre']))
                    <div class="muted"><strong>Sucursal:</strong> {{ $d['sucursal']['nombre'] }}</div>
                @endif
            </td>
            <td width="45%">
                <div class="titulo">{{ $vm->titulo }}</div>
                <div class="muted">Generado: {{ $vm->generadoEn }} · {{ $vm->usuario }}</div>
            </td>
        </tr>
    </table>

    <table class="resumen">
        <tr>
            <td><div class="label">Total</div><div class="valor">{{ (int) ($d['resumen']['total'] ?? 0) }}</div></td>
            <td><div class="label">Activos</div><div class="valor">{{ (int) ($d['resumen']['activos'] ?? 0) }}</div></td>
            <td><div class="label">Inactivos</div><div class="valor">{{ (int) ($d['resumen']['inactivos'] ?? 0) }}</div></td>
            <td><div class="label">Stock bajo</div><div class="valor alerta">{{ (int) ($d['resumen']['stock_bajo'] ?? 0) }}</div></td>
            <td><div class="label">Sin stock</div><div class="valor alerta">{{ (int) ($d['resumen']['sin_stock'] ?? 0) }}</div></td>
        </tr>
    </table>

    <table class="detalle">
        <thead>
        <tr>
            <th>Categoría</th>
            <th>Material</th>
            <th>Descripción</th>
            <th class="num">Precio</th>
            <th class="num">Stock</th>
            <th class="num">Mínimo</th>
            <th>Estado</th>
            <th>Alerta</th>
        </tr>
        </thead>
        <tbody>
        @forelse (($d['data'] ?? []) as $fila)
            <tr>
                <td>{{ $fila['categoria'] ?? '' }}</td>
                <td>{{ $fila['nombre'] ?? '' }}</td>
                <td>{{ $fila['descripcion'] ?? '' }}</td>
                <td class="num">{{ $fila['precio'] ?? '' }}</td>
                <td class="num">{{ (int) ($fila['stock'] ?? 0) }}</td>
                <td class="num">{{ (int) ($fila['stock_minimo'] ?? 0) }}</td>
                <td>{{ $fila['estado'] ?? '' }}</td>
                <td class="{{ ($fila['alerta'] ?? '') !== '' ? 'alerta' : '' }}">{{ $fila['alerta'] ?? '' }}</td>
            </tr>
        @empty
            <tr><td class="vacio" colspan="8">Sin resultados para los filtros seleccionados.</td></tr>
        @endforelse
        </tbody>
    </table>

    <div class="leyenda">
        Catálogo global con stock por sucursal. El precio es el vigente del catálogo.
        Stock bajo: stock actual menor al mínimo configurado. Sin stock: stock actual en cero.
    </div>
</body>
</html>
