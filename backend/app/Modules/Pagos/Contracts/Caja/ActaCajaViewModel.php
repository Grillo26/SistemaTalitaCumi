<?php

namespace App\Modules\Pagos\Contracts\Caja;

use App\Modules\Pagos\Enums\TipoEntregaActa;

/**
 * View-model puro del acta, construido desde el snapshot del cierre.
 */
final readonly class ActaCajaViewModel
{
    /**
     * @param  array<string, mixed>  $contenido
     */
    public function __construct(
        public array $contenido,
        public TipoEntregaActa $marca,
        public ?string $fechaReimpresion,
        public bool $reemplazado = false,
    ) {}

    public function esReimpresion(): bool
    {
        return $this->marca === TipoEntregaActa::REIMPRESION;
    }

    public function titulo(): string
    {
        return 'ACTA DE CIERRE DE CAJA';
    }
}
