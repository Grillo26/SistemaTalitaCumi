<?php

namespace App\Modules\Pagos\Events\Comprobantes;

final readonly class ComprobanteAnulacionEmitido
{
    public function __construct(
        public int $comprobanteId,
        public int $pagoId,
        public int $sucursalId,
        public string $numeroVisible,
        public int $actorId,
        public ?string $ip = null,
        public string $tipo = 'anulacion',
    ) {}
}
