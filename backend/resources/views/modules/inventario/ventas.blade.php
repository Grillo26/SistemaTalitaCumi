<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <style>
        @page { margin: 10mm; }
        * { box-sizing: border-box; }
        body { font-family: "DejaVu Sans", sans-serif; font-size: 7.2pt; color: #1f2937; margin: 0; }
        .header { width: 100%; border-bottom: 1px solid #d1d5db; padding-bottom: 7px; margin-bottom: 9px; }
        .header td { vertical-align: top; }
        .centro { font-size: 12pt; font-weight: bold; }
        .muted { color: #6b7280; font-size: 6.8pt; }
        .titulo { font-size: 12pt; font-weight: bold; text-align: right; }
        .resumen { width: 100%; border-collapse: collapse; margin-bottom: 8px; }
        .resumen td { border: 1px solid #e5e7eb; padding: 4px 5px; }
        .resumen .label { color: #6b7280; font-size: 6.6pt; }
        .resumen .valor { font-weight: bold; font-size: 9pt; }
        table.detalle { width: 100%; border-collapse: collapse; }
        .detalle th { background: #f3f4f6; border: 1px solid #e5e7eb; padding: 3px 4px; text-align: left; font-size: 6.4pt; }
        .detalle td { border: 1px solid #e5e7eb; padding: 3px 4px; vertical-align: top; }
        .num { text-align: right; white-space: nowrap; }
        .items { margin: 0; padding-left: 9px; }
        .items li { margin: 0 0 1px 0; }
        .vacio { color: #6b7280; font-style: italic; padding: 8px; }
        .leyenda { margin-top: 10px; border-top: 1px dashed #9ca3af; padding-top: 5px; font-size: 6.8pt; color: #4b5563; }
        .anulada { color: #b91c1c; font-weight: bold; }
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
            <td><div class="label">Ventas</div><div class="valor">{{ (int) ($d['resumen']['total'] ?? 0) }}</div></td>
            <td><div class="label">Pagadas</div><div class="valor">{{ (int) ($d['resumen']['pagadas'] ?? 0) }}</div></td>
            <td><div class="label">Anuladas</div><div class="valor">{{ (int) ($d['resumen']['anuladas'] ?? 0) }}</div></td>
            <td><div class="label">Ingreso vigente</div><div class="valor">{{ \App\Modules\Inventario\Support\VentaReportePresenter::importe((string) ($d['resumen']['monto_pagado'] ?? '0.00')) }}</div></td>
            <td><div class="label">Monto anulado</div><div class="valor">{{ \App\Modules\Inventario\Support\VentaReportePresenter::importe((string) ($d['resumen']['monto_anulado'] ?? '0.00')) }}</div></td>
        </tr>
    </table>

    <table class="detalle">
        <thead>
        <tr>
            <th>Venta</th>
            <th>Fecha</th>
            <th>Sucursal</th>
            <th>Paciente</th>
            <th>Comprador</th>
            <th>Materiales</th>
            <th class="num">Total</th>
            <th>Medio</th>
            <th>Estado</th>
        </tr>
        </thead>
        <tbody>
        @forelse (($d['data'] ?? []) as $fila)
            <tr>
                <td>#{{ $fila['id'] ?? '' }}</td>
                <td>{{ $fila['fecha_venta'] ?? '' }}</td>
                <td>{{ $fila['sucursal'] ?? '' }}</td>
                <td>{{ $fila['paciente'] ?? '' }}</td>
                <td>{{ $fila['comprador'] ?? '' }}</td>
                <td>
                    <ul class="items">
                        @foreach (($fila['items'] ?? []) as $item)
                            <li>{{ (int) ($item['cantidad'] ?? 0) }} × {{ $item['material'] ?? '' }} — {{ $item['subtotal'] ?? '' }}</li>
                        @endforeach
                    </ul>
                </td>
                <td class="num">{{ $fila['total'] ?? '' }}</td>
                <td>{{ $fila['medio_pago'] ?? '' }}</td>
                <td class="{{ ($fila['estado'] ?? '') === 'anulada' ? 'anulada' : '' }}">{{ $fila['estado_label'] ?? '' }}</td>
            </tr>
        @empty
            <tr><td class="vacio" colspan="9">Sin ventas para los filtros seleccionados.</td></tr>
        @endforelse
        </tbody>
    </table>

    <div class="leyenda">
        {{ $d['leyenda'] ?? 'Este documento no es factura.' }}
    </div>
</body>
</html>
