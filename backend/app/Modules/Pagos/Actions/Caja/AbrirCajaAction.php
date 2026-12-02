<?php

namespace App\Modules\Pagos\Actions\Caja;

use App\Models\User;
use App\Modules\Organizacion\Contracts\BranchDirectoryContract;
use App\Modules\Organizacion\Contracts\UserBranchAccessContract;
use App\Modules\Pagos\Enums\EstadoCaja;
use App\Modules\Pagos\Enums\EstadoCajaDia;
use App\Modules\Pagos\Events\Caja\CajaAbierta;
use App\Modules\Pagos\Exceptions\Caja\CajaFechaInvalidaException;
use App\Modules\Pagos\Exceptions\Caja\CajaNotFoundException;
use App\Modules\Pagos\Exceptions\Caja\CajaYaCerradaException;
use App\Modules\Pagos\Models\Caja;
use App\Modules\Pagos\Rules\Caja\CajaEstadoDiaRule;
use App\Modules\Pagos\Rules\Caja\MontoCajaRule;
use App\Modules\Pagos\Support\Caja\CajaSettings;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

/**
 * [08.03/RF-001, RF-002, CU-01, CA-001, CA-002, RN-001]
 *
 * Abre la caja del día actual. Si ya existe abierta devuelve la existente
 * (`reutilizada = true`); si está cerrada exige reapertura.
 */
final class AbrirCajaAction
{
    public function __construct(
        private readonly UserBranchAccessContract $access,
        private readonly BranchDirectoryContract $branches,
        private readonly CajaSettings $settings,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     * @return array{caja: Caja, reutilizada: bool}
     */
    public function __invoke(array $data, User $actor, ?string $ip = null): array
    {
        $sucursalId = (int) $data['sucursal_id'];
        $fecha = $this->fecha($data);

        if (! $this->access->puedeAcceder($actor->id, $sucursalId)) {
            throw new CajaNotFoundException;
        }

        $this->branches->asegurarActiva($sucursalId);

        $montoInicial = MontoCajaRule::normalizar(
            $data['monto_inicial'] ?? null,
            true,
            'El monto inicial debe ser un decimal mayor o igual a cero, con máximo dos decimales.',
        );

        try {
            return DB::transaction(function () use ($sucursalId, $fecha, $montoInicial, $actor, $ip): array {
                $existente = Caja::query()
                    ->where('caja.sucursal_id', $sucursalId)
                    ->whereDate('caja.fecha', $fecha)
                    ->lockForUpdate()
                    ->first();

                if ($existente !== null) {
                    return $this->resultadoExistente($existente);
                }

                $caja = Caja::query()->create([
                    'sucursal_id' => $sucursalId,
                    'fecha' => $fecha,
                    'monto_inicial' => $montoInicial,
                    'estado' => EstadoCaja::ABIERTA->value,
                    'version' => 1,
                    'abierta_por' => $actor->id,
                    'abierta_en' => now(),
                ]);

                event(new CajaAbierta(
                    cajaId: (int) $caja->id,
                    sucursalId: $sucursalId,
                    fecha: $fecha,
                    montoInicial: $montoInicial,
                    actorId: (int) $actor->id,
                    ip: $ip,
                ));

                return ['caja' => $caja->refresh(), 'reutilizada' => false];
            });
        } catch (QueryException $exception) {
            if (! $this->esConflictoUnico($exception)) {
                throw $exception;
            }

            $existente = Caja::query()
                ->where('caja.sucursal_id', $sucursalId)
                ->whereDate('caja.fecha', $fecha)
                ->first();

            if ($existente === null) {
                throw $exception;
            }

            return $this->resultadoExistente($existente);
        }
    }

    /**
     * @return array{caja: Caja, reutilizada: bool}
     */
    private function resultadoExistente(Caja $caja): array
    {
        $estado = CajaEstadoDiaRule::para($caja);

        if ($estado !== EstadoCajaDia::ABIERTA) {
            throw new CajaYaCerradaException;
        }

        return ['caja' => $caja, 'reutilizada' => true];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function fecha(array $data): string
    {
        $hoy = CarbonImmutable::now($this->settings->zonaHoraria())->toDateString();
        $fecha = isset($data['fecha']) && $data['fecha'] !== '' ? (string) $data['fecha'] : $hoy;

        if ($fecha !== $hoy) {
            throw new CajaFechaInvalidaException(
                'Solo se puede abrir la caja del día actual. Los cierres de días anteriores se consultan.',
            );
        }

        return $fecha;
    }

    private function esConflictoUnico(QueryException $exception): bool
    {
        return $exception->getCode() === '23505'
            || str_contains(mb_strtolower($exception->getMessage()), 'unique')
            || str_contains(mb_strtolower($exception->getMessage()), 'caja_sucursal_fecha');
    }
}
