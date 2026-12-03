<?php

namespace App\Modules\Reportes\Support\Ingresos;

/**
 * Período resuelto del reporte de ingresos.
 *
 * `hastaDatos` puede ser menor que `hasta` en la semana actual: la UI muestra
 * los siete días, pero las consultas no incluyen fechas futuras (RN-007).
 */
final readonly class IngresoPeriodo
{
    /**
     * @param  list<string>  $dias
     */
    public function __construct(
        public string $tipo,
        public string $desde,
        public string $hasta,
        public string $hastaDatos,
        public array $dias,
        public string $etiqueta,
        public ?string $semanaIso,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'tipo' => $this->tipo,
            'desde' => $this->desde,
            'hasta' => $this->hasta,
            'etiqueta' => $this->etiqueta,
            'semana_iso' => $this->semanaIso,
            'dias' => $this->dias,
        ];
    }
}
