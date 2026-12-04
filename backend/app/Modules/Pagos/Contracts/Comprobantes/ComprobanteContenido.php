<?php

namespace App\Modules\Pagos\Contracts\Comprobantes;

/**
 * Snapshot de impresión de un comprobante (08.02/RF-002).
 *
 * Solo contiene lo que se imprime: nunca CI, datos clínicos ni tipo de diagnóstico.
 */
final readonly class ComprobanteContenido
{
    /**
     * @param  array<string, mixed>  $centro
     * @param  array<string, mixed>  $sucursal
     * @param  array<string, string>  $numero
     * @param  array<string, string>  $moneda
     * @param  array<string, mixed>|null  $logo
     * @param  array<string, string>|null  $anulacion
     * @param  array<string, string>|null  $original
     */
    public function __construct(
        public array $centro,
        public array $sucursal,
        public array $numero,
        public string $fechaPago,
        public string $fechaEmision,
        public string $pacienteNombre,
        public string $tutorNombre,
        public string $concepto,
        public ?string $periodo,
        public string $montoValor,
        public string $montoTexto,
        public string $medioCodigo,
        public string $medioNombre,
        public string $usuarioNombre,
        public ?string $saldoValor,
        public ?string $saldoTexto,
        public string $leyenda,
        public array $moneda,
        public ?array $logo,
        public ?array $anulacion = null,
        public ?array $original = null,
        public ?string $referenciaPago = null,
        public array $items = [],
        public ?string $comprador = null,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            centro: (array) ($data['centro'] ?? []),
            sucursal: (array) ($data['sucursal'] ?? []),
            numero: (array) ($data['numero'] ?? []),
            fechaPago: (string) ($data['fecha_pago'] ?? ''),
            fechaEmision: (string) ($data['fecha_emision'] ?? ''),
            pacienteNombre: (string) ($data['paciente']['nombre'] ?? ''),
            tutorNombre: (string) ($data['tutor']['nombre'] ?? ''),
            concepto: (string) ($data['concepto'] ?? ''),
            periodo: isset($data['periodo']) && $data['periodo'] !== '' ? (string) $data['periodo'] : null,
            montoValor: (string) ($data['monto']['valor'] ?? '0.00'),
            montoTexto: (string) ($data['monto']['texto'] ?? ''),
            medioCodigo: (string) ($data['medio']['codigo'] ?? ''),
            medioNombre: (string) ($data['medio']['nombre'] ?? ''),
            usuarioNombre: (string) ($data['usuario_registro']['nombre'] ?? ''),
            saldoValor: isset($data['saldo']['valor']) ? (string) $data['saldo']['valor'] : null,
            saldoTexto: isset($data['saldo']['texto']) ? (string) $data['saldo']['texto'] : null,
            leyenda: (string) ($data['leyenda_no_factura'] ?? ''),
            moneda: (array) ($data['moneda'] ?? []),
            logo: isset($data['logo']) && is_array($data['logo']) ? $data['logo'] : null,
            anulacion: isset($data['anulacion']) && is_array($data['anulacion']) ? $data['anulacion'] : null,
            original: isset($data['original']) && is_array($data['original']) ? $data['original'] : null,
            referenciaPago: isset($data['medio']['referencia']) && $data['medio']['referencia'] !== ''
                ? (string) $data['medio']['referencia']
                : null,
            items: isset($data['items']) && is_array($data['items']) ? $data['items'] : [],
            comprador: isset($data['comprador']) && $data['comprador'] !== ''
                ? (string) $data['comprador']
                : null,
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'centro' => $this->centro,
            'sucursal' => $this->sucursal,
            'numero' => $this->numero,
            'fecha_pago' => $this->fechaPago,
            'fecha_emision' => $this->fechaEmision,
            'paciente' => ['nombre' => $this->pacienteNombre],
            'tutor' => ['nombre' => $this->tutorNombre],
            'concepto' => $this->concepto,
            'periodo' => $this->periodo,
            'monto' => ['valor' => $this->montoValor, 'texto' => $this->montoTexto],
            'medio' => [
                'codigo' => $this->medioCodigo,
                'nombre' => $this->medioNombre,
                'referencia' => $this->referenciaPago,
            ],
            'usuario_registro' => ['nombre' => $this->usuarioNombre],
            'saldo' => $this->saldoValor === null
                ? null
                : ['valor' => $this->saldoValor, 'texto' => $this->saldoTexto],
            'leyenda_no_factura' => $this->leyenda,
            'moneda' => $this->moneda,
            'logo' => $this->logo,
            'anulacion' => $this->anulacion,
            'original' => $this->original,
            'items' => $this->items,
            'comprador' => $this->comprador,
        ];
    }
}
