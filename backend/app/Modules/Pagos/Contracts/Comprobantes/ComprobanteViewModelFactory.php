<?php

namespace App\Modules\Pagos\Contracts\Comprobantes;

use App\Modules\Pagos\Enums\ComprobanteMarca;
use App\Modules\Pagos\Enums\PapelComprobante;
use App\Modules\Pagos\Models\Comprobante;
use App\Modules\Pagos\Support\Comprobantes\ComprobanteDateFormatter;
use App\Modules\Pagos\Support\Comprobantes\ComprobanteLogoStorage;
use Carbon\CarbonInterface;

/**
 * Convierte el comprobante persistido + marcas en el view-model de PDF.
 */
final class ComprobanteViewModelFactory
{
    public function __construct(private readonly ComprobanteLogoStorage $logos) {}

    public function make(
        Comprobante $comprobante,
        ComprobanteMarca $marca,
        PapelComprobante $papel,
        bool $anulado,
        ?CarbonInterface $reimpresionEn,
        string $zona,
    ): ComprobanteViewModel {
        $contenido = ComprobanteContenido::fromArray((array) $comprobante->contenido);
        $logoPath = $contenido->logo !== null
            ? $this->logos->rutaAbsoluta((string) $contenido->logo['path'])
            : null;

        return new ComprobanteViewModel(
            tipo: $comprobante->tipo,
            contenido: $contenido,
            marca: $marca,
            anulado: $anulado && in_array($comprobante->tipo->value, ['pago', 'venta'], true),
            fechaReimpresion: $reimpresionEn !== null
                ? ComprobanteDateFormatter::fechaHora($reimpresionEn, $zona)
                : null,
            papel: $papel,
            logoPath: $logoPath,
        );
    }
}
