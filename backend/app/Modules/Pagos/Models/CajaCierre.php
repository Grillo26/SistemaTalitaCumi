<?php

namespace App\Modules\Pagos\Models;

use App\Models\User;
use App\Modules\Organizacion\Models\Branch;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use LogicException;

/**
 * Cierre versionado e inmutable de una caja (08.03/RF-009, RF-011, RN-009).
 *
 * `contenido` es el snapshot que alimenta el acta y el CSV. Un nuevo cierre
 * tras una reapertura apunta al anterior en `reemplaza_a_id`; el anterior no
 * se modifica, solo se marca como reemplazado al consultarlo.
 */
class CajaCierre extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'caja_cierre';

    protected $fillable = [
        'caja_id',
        'version',
        'reemplaza_a_id',
        'sucursal_id',
        'fecha',
        'monto_inicial',
        'efectivo_bruto',
        'qr_bruto',
        'efectivo_anulado',
        'qr_anulado',
        'gastos_total',
        'esperado_efectivo',
        'monto_contado',
        'diferencia',
        'observaciones',
        'contenido',
        'cerrado_por',
        'cerrado_en',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'caja_id' => 'integer',
            'version' => 'integer',
            'reemplaza_a_id' => 'integer',
            'sucursal_id' => 'integer',
            'fecha' => 'date:Y-m-d',
            'monto_inicial' => 'decimal:2',
            'efectivo_bruto' => 'decimal:2',
            'qr_bruto' => 'decimal:2',
            'efectivo_anulado' => 'decimal:2',
            'qr_anulado' => 'decimal:2',
            'gastos_total' => 'decimal:2',
            'esperado_efectivo' => 'decimal:2',
            'monto_contado' => 'decimal:2',
            'diferencia' => 'decimal:2',
            'contenido' => 'array',
            'cerrado_por' => 'integer',
            'cerrado_en' => 'datetime',
            'created_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function (): never {
            throw new LogicException('Los cierres de caja son inmutables: no se editan (08.03/RN-009).');
        });

        static::deleting(function (): never {
            throw new LogicException('Los cierres de caja no se eliminan; se reabren con autorización (08.03/RN-009).');
        });
    }

    public function caja(): BelongsTo
    {
        return $this->belongsTo(Caja::class, 'caja_id');
    }

    public function sucursal(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'sucursal_id');
    }

    public function cerradoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cerrado_por');
    }

    public function reemplazaA(): BelongsTo
    {
        return $this->belongsTo(self::class, 'reemplaza_a_id');
    }

    public function reemplazadoPor(): HasOne
    {
        return $this->hasOne(self::class, 'reemplaza_a_id');
    }

    public function entregas(): HasMany
    {
        return $this->hasMany(CajaCierreEntrega::class, 'cierre_id');
    }

    public function scopePorSucursales(Builder $query, array $sucursalIds): Builder
    {
        return $query->whereIn('caja_cierre.sucursal_id', $sucursalIds);
    }

    public function estaReemplazado(): bool
    {
        return $this->relationLoaded('reemplazadoPor')
            ? $this->reemplazadoPor !== null
            : $this->reemplazadoPor()->exists();
    }
}
