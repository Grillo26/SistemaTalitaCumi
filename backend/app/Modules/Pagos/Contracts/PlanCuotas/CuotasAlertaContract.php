<?php

namespace App\Modules\Pagos\Contracts\PlanCuotas;

/**
 * Contrato de lectura para 9.2 — Alertas de próximo pago
 * (docs/09_REPORTES_ALERTAS/02_alertas_proximo_pago.md, 09.2/RF-004).
 *
 * 9.2 decide el alcance por sucursal, la ventana y el permiso de contacto.
 * El contrato devuelve solo datos de la cuota y snapshots del plan; el
 * teléfono se obtiene desde el contrato de tutores de 04.
 */
interface CuotasAlertaContract
{
    /**
     * @param  list<int>  $sucursalIds
     * @return list<CuotaAlertaItem>
     */
    public function alertas(
        array $sucursalIds,
        string $hoy,
        int $dias,
        ?string $estado = null,
    ): array;

    /**
     * Entidades que tienen un plan de cuotas activo.
     *
     * 9.2 lo usa para no duplicar el saldo global de una entidad cuando sus
     * cuotas ya están representadas en el panel.
     *
     * @param  list<array{tipo:string, id:int}>  $entidades
     * @return array<string, bool> clave "tipo:id" => true
     */
    public function planesActivos(array $entidades): array;
}
