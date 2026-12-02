<?php

namespace App\Modules\Pagos\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Catálogo cerrado y configurable de motivos de anulación (08.04/RF-002,
 * RNF-011).
 *
 * No se elimina: se activa o desactiva. Los códigos son estables y
 * `pago_anulacion` conserva un snapshot del código y del nombre.
 */
class MotivoAnulacion extends Model
{
    protected $table = 'motivo_anulacion';

    protected $fillable = [
        'codigo',
        'nombre',
        'descripcion',
        'requiere_observacion',
        'activo',
        'orden',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'requiere_observacion' => 'boolean',
            'activo' => 'boolean',
            'orden' => 'integer',
        ];
    }

    public function scopeActivos(Builder $query): Builder
    {
        return $query->where('motivo_anulacion.activo', true);
    }

    public function scopeOrdenados(Builder $query): Builder
    {
        return $query->orderBy('motivo_anulacion.orden')->orderBy('motivo_anulacion.id');
    }
}
