<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <style>
        @page { margin: 10mm; }
        * { box-sizing: border-box; }
        body { font-family: "DejaVu Sans", sans-serif; font-size: 9pt; color: #1f2937; margin: 0; }
        .header { width: 100%; border-bottom: 1px solid #d1d5db; padding-bottom: 6px; margin-bottom: 8px; }
        .header td { vertical-align: top; }
        .logo { max-height: 46px; max-width: 120px; }
        .centro { font-size: 12pt; font-weight: bold; }
        .muted { color: #6b7280; font-size: 8pt; }
        .titulo { font-size: 10.5pt; font-weight: bold; text-align: right; letter-spacing: .2px; }
        .numero { font-size: 10pt; text-align: right; margin-top: 2px; }
        .datos { width: 100%; border-collapse: collapse; margin-top: 9px; }
        .datos td { padding: 3px 4px; vertical-align: top; }
        .datos .label { color: #6b7280; width: 24%; }
        .items { width: 100%; border-collapse: collapse; margin-top: 8px; }
        .items th { background: #f3f4f6; border: 1px solid #e5e7eb; padding: 3px 4px; text-align: left; font-size: 7.5pt; }
        .items td { border: 1px solid #e5e7eb; padding: 3px 4px; vertical-align: top; }
        .num { text-align: right; white-space: nowrap; }
        .destacado { font-size: 11pt; font-weight: bold; }
        .caja { border: 1px solid #d1d5db; padding: 6px; margin-top: 8px; }
        .marca { border: 2px solid #b91c1c; color: #b91c1c; font-weight: bold; text-align: center; padding: 4px; margin: 6px 0; font-size: 11pt; letter-spacing: 1px; }
        .marca-reimpresion { border-color: #92400e; color: #92400e; }
        .leyenda { margin-top: 10px; border-top: 1px dashed #9ca3af; padding-top: 5px; font-size: 8pt; text-align: center; }
        .firma { margin-top: 24px; width: 60%; border-top: 1px solid #9ca3af; padding-top: 3px; font-size: 8pt; text-align: center; }
        .thermal { font-size: 7.5pt; }
        .thermal .titulo { font-size: 9pt; }
        .thermal .datos .label { width: 32%; }
        .thermal .logo { max-height: 34px; max-width: 90px; }
    </style>
</head>
<body class="@if($vm->papel->value === 'termico') thermal @endif">
    @php($c = $vm->contenido)
    <table class="header">
        <tr>
            <td width="52%">
                @if($vm->logoPath)
                    <img class="logo" src="file://{{ $vm->logoPath }}" alt="Logo">
                @endif
                <div class="centro">{{ $c->centro['nombre'] ?? '' }}</div>
                <div class="muted">{{ $c->centro['direccion'] ?? '' }}</div>
                @if(!empty($c->centro['telefono']))
                    <div class="muted">Tel. {{ $c->centro['telefono'] }}</div>
                @endif
            </td>
            <td width="48%">
                <div class="titulo">{{ $vm->titulo() }}</div>
                <div class="numero">N° {{ $c->numero['visible'] ?? '' }}</div>
                <div class="muted">{{ $c->sucursal['nombre'] ?? '' }} ({{ $c->sucursal['codigo'] ?? '' }})</div>
                @if(!empty($c->sucursal['direccion']))
                    <div class="muted">{{ $c->sucursal['direccion'] }}</div>
                @endif
                @if(!empty($c->sucursal['telefono']))
                    <div class="muted">Tel. {{ $c->sucursal['telefono'] }}</div>
                @endif
            </td>
        </tr>
    </table>

    @if($vm->anulado)
        <div class="marca">ANULADO</div>
    @endif
    @if($vm->esReimpresion())
        <div class="marca marca-reimpresion">REIMPRESIÓN · {{ $vm->fechaReimpresion }}</div>
    @endif

    <table class="datos">
        <tr>
            <td class="label">Fecha de pago</td>
            <td>{{ $c->fechaPago }}</td>
            <td class="label">Fecha de emisión</td>
            <td>{{ $c->fechaEmision }}</td>
        </tr>
        <tr>
            <td class="label">Paciente</td>
            <td>{{ $c->pacienteNombre }}</td>
            <td class="label">Tutor</td>
            <td>{{ $c->tutorNombre }}</td>
        </tr>
        @if($c->comprador)
            <tr>
                <td class="label">Comprador</td>
                <td colspan="3">{{ $c->comprador }}</td>
            </tr>
        @endif
        <tr>
            <td class="label">Concepto</td>
            <td colspan="3">{{ $c->concepto }}</td>
        </tr>
        @if($c->periodo)
            <tr>
                <td class="label">Período</td>
                <td colspan="3">{{ $c->periodo }}</td>
            </tr>
        @endif
        <tr>
            <td class="label">Monto</td>
            <td class="destacado">{{ $c->montoTexto }}</td>
            <td class="label">Medio</td>
            <td>{{ $c->medioNombre }}@if($c->referenciaPago) · Ref. {{ $c->referenciaPago }}@endif</td>
        </tr>
        <tr>
            <td class="label">Registrado por</td>
            <td>{{ $c->usuarioNombre }}</td>
            <td class="label">Sucursal</td>
            <td>{{ $c->sucursal['nombre'] ?? '' }}</td>
        </tr>
        @if($c->saldoTexto !== null)
            <tr>
                <td class="label">Saldo pendiente</td>
                <td colspan="3" class="destacado">{{ $c->saldoTexto }}</td>
            </tr>
        @endif
    </table>

    @if(!empty($c->items))
        <table class="items">
            <thead>
            <tr>
                <th>Material</th>
                <th class="num">Cantidad</th>
                <th class="num">Precio unitario</th>
                <th class="num">Subtotal</th>
            </tr>
            </thead>
            <tbody>
            @foreach($c->items as $item)
                <tr>
                    <td>{{ $item['nombre'] ?? '' }}</td>
                    <td class="num">{{ (int) ($item['cantidad'] ?? 0) }}</td>
                    <td class="num">{{ $item['precio_texto'] ?? $item['precio_unitario'] ?? '' }}</td>
                    <td class="num">{{ $item['subtotal_texto'] ?? $item['subtotal'] ?? '' }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    @endif

    @if($vm->tipo->value === 'anulacion' && $c->anulacion !== null)
        <div class="caja">
            <strong>Motivo de anulación:</strong> {{ $c->anulacion['motivo'] ?? '' }}<br>
            <strong>Fecha de anulación:</strong> {{ $c->anulacion['fecha'] ?? '' }}<br>
            <strong>Usuario:</strong> {{ $c->anulacion['usuario'] ?? '' }}<br>
            @if($c->original !== null)
                <strong>Comprobante original:</strong> {{ $c->original['numero_visible'] ?? '' }} · {{ $c->original['fecha'] ?? '' }}
            @endif
        </div>
    @endif

    <div class="leyenda">{{ $c->leyenda }}</div>

    @if(config('pagos.comprobante.mostrar_firma', false))
        <div class="firma">Firma / sello</div>
    @endif
</body>
</html>
