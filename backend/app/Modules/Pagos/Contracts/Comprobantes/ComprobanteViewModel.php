<?php

namespace App\Modules\Pagos\Contracts\Comprobantes;

use App\Modules\Pagos\Enums\ComprobanteMarca;
use App\Modules\Pagos\Enums\PapelComprobante;
use App\Modules\Pagos\Enums\TipoComprobante;

/**
 * View-model puro para renderizar el PDF, sin consultar datos vivos.
 */
final readonly class ComprobanteViewModel
{
    public function __construct(
        public TipoComprobante $tipo,
        public ComprobanteContenido $contenido,
        public ComprobanteMarca $marca,
        public bool $anulado,
        public ?string $fechaReimpresion,
        public PapelComprobante $papel,
        public ?string $logoPath,
    ) {}

    public function titulo(): string
    {
        return match ($this->tipo) {
            TipoComprobante::ANULACION => 'COMPROBANTE DE ANULACIÓN',
            TipoComprobante::VENTA => 'COMPROBANTE DE VENTA',
            default => 'COMPROBANTE DE PAGO',
        };
    }

    public function esReimpresion(): bool
    {
        return $this->marca === ComprobanteMarca::REIMPRESION;
    }
}
