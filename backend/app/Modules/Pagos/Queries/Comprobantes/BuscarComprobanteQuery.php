<?php

namespace App\Modules\Pagos\Queries\Comprobantes;

use App\Models\User;
use App\Modules\Organizacion\Contracts\ParameterReaderContract;
use App\Modules\Organizacion\Contracts\UserBranchAccessContract;
use App\Modules\Organizacion\Exceptions\ParameterNotFoundException;
use App\Modules\Pagos\Models\Comprobante;
use App\Modules\Pagos\Rules\Comprobantes\NormalizarNumeroComprobanteRule;
use Illuminate\Database\Eloquent\Collection;

/**
 * Búsqueda por número con o sin prefijo y ceros (08.02/RF-009).
 *
 * Devuelve todas las coincidencias dentro del alcance, con sucursal visible.
 */
final class BuscarComprobanteQuery
{
    public function __construct(
        private readonly UserBranchAccessContract $access,
        private readonly ParameterReaderContract $parameters,
    ) {}

    /**
     * @return Collection<int, Comprobante>
     */
    public function __invoke(string $numero, User $actor): Collection
    {
        $accesibles = $this->access->accesibles($actor->id);
        $normalizado = NormalizarNumeroComprobanteRule::normalizar($numero);

        if ($accesibles === [] || $normalizado === '') {
            return new Collection;
        }

        $query = Comprobante::query()
            ->with(['pago', 'entregas'])
            ->porSucursales($accesibles)
            ->where(function ($sub) use ($normalizado): void {
                $sub->where('numero_visible', $normalizado)
                    ->orWhere('numero_correlativo', $normalizado);

                if (NormalizarNumeroComprobanteRule::soloDigitos($normalizado)) {
                    $ancho = $this->ancho();
                    $padded = str_pad($normalizado, $ancho, '0', STR_PAD_LEFT);
                    $sub->orWhere('numero_correlativo', 'like', '%'.$padded)
                        ->orWhere('numero_visible', 'like', '%'.$padded);
                } else {
                    $sub->orWhere('numero_correlativo', 'like', '%'.$normalizado.'%')
                        ->orWhere('numero_visible', 'like', '%'.$normalizado.'%');
                }
            })
            ->orderByDesc('fecha_emision')
            ->orderByDesc('id');

        return $query->get();
    }

    private function ancho(): int
    {
        try {
            $formato = (string) $this->parameters->obtener('comprobante.formato')->valor;
        } catch (ParameterNotFoundException) {
            $formato = null;
        }

        return NormalizarNumeroComprobanteRule::anchoNumero($formato);
    }
}
