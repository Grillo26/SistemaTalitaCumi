<?php

namespace App\Modules\Pagos\Models;

use App\Models\User;
use App\Modules\Organizacion\Models\Branch;
use App\Modules\Pagos\Enums\EstadoCaja;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use LogicException;

/**
 * Caja diaria por sucursal (08.03/RF-001, RF-002, RN-001).
 *
 * Una sola fila por `(sucursal, fecha)`. Es el ciclo operativo actual: la
 * reapertura reabre esta misma fila. Los cierres históricos viven en
 * `caja_cierre` y son inmutables.
 */
class Caja extends Model
{
    /** Campos de apertura que no pueden cambiar nunca. */
    public const CAMPOS_INMUTABLES = ['sucursal_id', 'fecha', 'monto_inicial', 'abierta_por', 'abierta_en'];

    protected $table = 'caja';

    public $timestamps = false;

    protected $fillable = [
        'sucursal_id',
        'fecha',
        'monto_inicial',
        'monto_contado',
        'diferencia',
        'estado',
        'version',
        'abierta_por',
        'cerrada_por',
        'abierta_en',
        'cerrada_en',
        'reabierta_por',
        'reabierta_en',
        'reapertura_motivo',
        'observaciones',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sucursal_id' => 'integer',
            'fecha' => 'date:Y-m-d',
            'monto_inicial' => 'decimal:2',
            'monto_contado' => 'decimal:2',
            'diferencia' => 'decimal:2',
            'estado' => EstadoCaja::class,
            'version' => 'integer',
            'abierta_por' => 'integer',
            'cerrada_por' => 'integer',
            'abierta_en' => 'datetime',
            'cerrada_en' => 'datetime',
            'reabierta_por' => 'integer',
            'reabierta_en' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function (Caja $caja): void {
            $intocables = array_intersect(array_keys($caja->getDirty()), self::CAMPOS_INMUTABLES);

            if ($intocables !== []) {
                throw new LogicException('Los datos de apertura de la caja son inmutables (08.03/RN-009).');
            }
        });

        static::deleting(function (): never {
            throw new LogicException('Las cajas no se eliminan; se conservan para auditoría (08.03/RN-009).');
        });
    }

    public function sucursal(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'sucursal_id');
    }

    public function abiertaPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'abierta_por');
    }

    public function cerradaPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cerrada_por');
    }

    public function reabiertaPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reabierta_por');
    }

    public function gastos(): HasMany
    {
        return $this->hasMany(CajaGasto::class, 'caja_id');
    }

    public function cierres(): HasMany
    {
        return $this->hasMany(CajaCierre::class, 'caja_id')->orderBy('version');
    }

    public function scopePorSucursales(Builder $query, array $sucursalIds): Builder
    {
        return $query->whereIn('caja.sucursal_id', $sucursalIds);
    }

    public function scopeAbiertas(Builder $query): Builder
    {
        return $query->where('caja.estado', EstadoCaja::ABIERTA->value);
    }
}
