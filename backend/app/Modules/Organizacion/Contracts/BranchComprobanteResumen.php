<?php

namespace App\Modules\Organizacion\Contracts;

use App\Modules\Organizacion\Models\Branch;

/**
 * Datos de sucursal que se imprimen en un comprobante (08.02/RF-002).
 *
 * No incluye email ni otros datos que no se imprimen.
 */
final readonly class BranchComprobanteResumen
{
    public function __construct(
        public int $id,
        public string $codigo,
        public string $nombre,
        public ?string $direccion,
        public ?string $telefono,
        public bool $activo,
    ) {}

    public static function fromBranch(Branch $branch): self
    {
        return new self(
            id: (int) $branch->id,
            codigo: (string) $branch->codigo,
            nombre: (string) $branch->nombre,
            direccion: $branch->direccion,
            telefono: $branch->telefono,
            activo: (bool) $branch->activo,
        );
    }
}
