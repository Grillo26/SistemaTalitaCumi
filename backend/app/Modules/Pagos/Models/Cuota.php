<?php

namespace App\Modules\Pagos\Models;

use App\Models\User;
use App\Modules\Pagos\Enums\EstadoCuota;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Cuota de un plan (08.05/RF-004, RF-005, RF-010).
 */
class Cuota extends Model
{
    protected $table = 'cuota';

    protected $fillable = [
        'plan_cuotas_id',
        'numero',
        'monto',
        'monto_pagado',
        'fecha_vencimiento',
        'estado',
        'motivo_anulacion',
        'anulada_en',
        'anulada_por',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'plan_cuotas_id' => 'integer',
            'numero' => 'integer',
            'monto' => 'decimal:2',
            'monto_pagado' => 'decimal:2',
            'fecha_vencimiento' => 'date:Y-m-d',
            'estado' => EstadoCuota::class,
            'anulada_en' => 'datetime',
            'anulada_por' => 'integer',
        ];
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(PlanCuota::class, 'plan_cuotas_id');
    }

    public function cuotaPagos(): HasMany
    {
        return $this->hasMany(CuotaPago::class, 'cuota_id');
    }

    public function anuladaPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'anulada_por');
    }

    public function scopePendientes(Builder $query): Builder
    {
        return $query->whereIn('cuota.estado', [
            EstadoCuota::PENDIENTE->value,
            EstadoCuota::PARCIAL->value,
        ]);
    }

    public function saldo(): string
    {
        return bcsub((string) $this->monto, (string) $this->monto_pagado, 2);
    }
}
