<?php

namespace App\Modules\Pagos\Models;

use App\Models\User;
use App\Modules\Pagos\Enums\EstadoPlanCuotas;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use LogicException;

/**
 * Plan de cuotas de una inscripción o paquete (08.05/RF-001, RF-002).
 *
 * No se elimina: se anula con motivo. Los totales `monto_pagado`,
 * `monto_anulado` y `saldo_pendiente` son cachés mantenidos por las Actions.
 */
class PlanCuota extends Model
{
    protected $table = 'plan_cuotas';

    protected $fillable = [
        'tipo_entidad',
        'entidad_id',
        'entidad_referencia_snapshot',
        'sucursal_id',
        'sucursal_codigo_snapshot',
        'sucursal_nombre_snapshot',
        'paciente_id',
        'paciente_codigo_snapshot',
        'paciente_nombre_snapshot',
        'tutor_id',
        'tutor_nombre_snapshot',
        'monto_total',
        'monto_pagado',
        'monto_anulado',
        'saldo_pendiente',
        'estado',
        'version',
        'creado_por',
        'anulado_en',
        'anulado_por',
        'motivo_anulacion',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'entidad_id' => 'integer',
            'sucursal_id' => 'integer',
            'paciente_id' => 'integer',
            'tutor_id' => 'integer',
            'monto_total' => 'decimal:2',
            'monto_pagado' => 'decimal:2',
            'monto_anulado' => 'decimal:2',
            'saldo_pendiente' => 'decimal:2',
            'estado' => EstadoPlanCuotas::class,
            'version' => 'integer',
            'creado_por' => 'integer',
            'anulado_en' => 'datetime',
            'anulado_por' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::deleting(function (): never {
            throw new LogicException('Los planes de cuotas no se eliminan: se anulan con motivo (08.05/RN-006).');
        });
    }

    public function cuotas(): HasMany
    {
        return $this->hasMany(Cuota::class, 'plan_cuotas_id')->orderBy('numero');
    }

    /**
     * Imputaciones históricas (vigentes y anuladas). Sirve para bloquear la
     * edición de un plan que ya tuvo pagos, aunque hayan sido anulados.
     */
    public function cuotaPagos(): HasManyThrough
    {
        return $this->hasManyThrough(
            CuotaPago::class,
            Cuota::class,
            'plan_cuotas_id',
            'cuota_id',
        );
    }

    public function creadoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'creado_por');
    }

    public function anuladoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'anulado_por');
    }

    public function scopePorSucursales(Builder $query, array $sucursalIds): Builder
    {
        return $query->whereIn('plan_cuotas.sucursal_id', $sucursalIds);
    }

    public function scopeActivos(Builder $query): Builder
    {
        return $query->where('plan_cuotas.estado', EstadoPlanCuotas::ACTIVO->value);
    }
}
