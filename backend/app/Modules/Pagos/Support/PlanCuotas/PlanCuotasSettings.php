<?php

namespace App\Modules\Pagos\Support\PlanCuotas;

use App\Modules\Organizacion\Contracts\ParameterReaderContract;
use App\Modules\Organizacion\Exceptions\ParameterNotFoundException;
use App\Modules\Pagos\Exceptions\PagoConfiguracionIncompletaException;
use App\Modules\Pagos\Support\PagosModule;

/**
 * Configuración de 08.05: zona horaria, máximo de cuotas y ventana de alertas.
 *
 * La ventana reutiliza `dias_alerta_vencimiento` de 01.03. El máximo se
 * configura por `PAGOS_PLAN_CUOTAS_MAX` (08.05/RNF-011).
 */
final class PlanCuotasSettings
{
    public function __construct(private readonly ParameterReaderContract $parametros) {}

    public function zona(): string
    {
        try {
            return (string) $this->parametros->obtener(PagosModule::CONFIG_ZONA_HORARIA)->valor;
        } catch (ParameterNotFoundException) {
            throw new PagoConfiguracionIncompletaException('Falta el parámetro zona_horaria. No se puede operar el plan de cuotas.');
        }
    }

    public function hoy(): string
    {
        return now($this->zona())->toDateString();
    }

    public function maxCuotas(): int
    {
        return max(1, (int) config('pagos.plan_cuotas_max', 12));
    }

    public function diasAlerta(): int
    {
        try {
            return max(1, (int) $this->parametros->obtener('dias_alerta_vencimiento')->valor);
        } catch (ParameterNotFoundException) {
            throw new PagoConfiguracionIncompletaException('Falta el parámetro dias_alerta_vencimiento. No se puede calcular la alerta de cuotas.');
        }
    }
}
