<?php

namespace App\Modules\Pagos\Support\Anulaciones;

/**
 * Bloqueo calculado por la regla de efecto (08.04/RF-016).
 */
final readonly class EfectoAnulacionBloqueo
{
    public function __construct(
        public string $codigo,
        public string $mensaje,
        public ?string $accionSugerida = null,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'codigo' => $this->codigo,
            'mensaje' => $this->mensaje,
            'accion_sugerida' => $this->accionSugerida,
        ];
    }
}
