<?php

namespace App\Modules\Pagos\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Catálogo configurable de motivos de gastos menores (08.03/RNF-011).
 */
class CajaGastoMotivo extends Model
{
    protected $table = 'caja_gasto_motivo';

    protected $fillable = [
        'codigo',
        'nombre',
        'activo',
        'orden',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'activo' => 'boolean',
            'orden' => 'integer',
        ];
    }

    public function scopeActivos(Builder $query): Builder
    {
        return $query->where('activo', true)->orderBy('orden')->orderBy('id');
    }
}
