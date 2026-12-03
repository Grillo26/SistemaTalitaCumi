<?php

namespace App\Modules\Pagos\Events\Comprobantes;

final readonly class ComprobanteEmitido
{
    public function __construct(
        public int $comprobanteId,
        public int $pagoId,
        public int $sucursalId,
        public string $numeroVisible,
        public string $tipo,
        public int $actorId,
        public ?string $ip = null,
    ) {}
}
