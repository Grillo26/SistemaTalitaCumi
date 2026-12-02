<?php

namespace App\Modules\Pagos\Models;

use App\Models\User;
use App\Modules\Pagos\Enums\EstadoGastoCaja;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/**
 * Gasto menor de una caja (08.03/RF-005, RN-004).
 *
 * Inmutable en sus datos; solo cambia `vigente → anulado` con motivo.
 */
class CajaGasto extends Model
{
    public const UPDATED_AT = null;

    public const CAMPOS_ANULACION = ['estado', 'anulado_en', 'anulado_por', 'motivo_anulacion'];

    protected $table = 'caja_gasto';

    protected $fillable = [
        'caja_id',
        'motivo',
        'motivo_codigo',
        'monto',
        'comprobante',
        'usuario_id',
        'estado',
        'anulado_en',
        'anulado_por',
        'motivo_anulacion',
        'clave_idempotencia',
        'hash_solicitud',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'caja_id' => 'integer',
            'monto' => 'decimal:2',
            'usuario_id' => 'integer',
            'estado' => EstadoGastoCaja::class,
            'anulado_en' => 'datetime',
            'anulado_por' => 'integer',
            'created_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function (CajaGasto $gasto): void {
            $noPermitidos = array_diff(array_keys($gasto->getDirty()), self::CAMPOS_ANULACION);

            if ($noPermitidos !== []) {
                throw new LogicException('Los gastos de caja son inmutables: solo pueden anularse con motivo (08.03/RN-004).');
            }

            $estadoOriginal = $gasto->getOriginal('estado');
            $estadoOriginal = $estadoOriginal instanceof EstadoGastoCaja ? $estadoOriginal->value : $estadoOriginal;

            if ($estadoOriginal !== EstadoGastoCaja::VIGENTE->value) {
                throw new LogicException('Solo un gasto vigente puede anularse (08.03/RN-004).');
            }
        });

        static::deleting(function (): never {
            throw new LogicException('Los gastos de caja no se eliminan: se anulan con motivo (08.03/RN-004).');
        });
    }

    public function caja(): BelongsTo
    {
        return $this->belongsTo(Caja::class, 'caja_id');
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'usuario_id');
    }

    public function anuladoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'anulado_por');
    }

    public function motivoCatalogo(): BelongsTo
    {
        return $this->belongsTo(CajaGastoMotivo::class, 'motivo_codigo', 'codigo');
    }

    public function scopeVigentes(Builder $query): Builder
    {
        return $query->where('caja_gasto.estado', EstadoGastoCaja::VIGENTE->value);
    }
}
