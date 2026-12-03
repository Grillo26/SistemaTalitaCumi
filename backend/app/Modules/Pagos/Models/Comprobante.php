<?php

namespace App\Modules\Pagos\Models;

use App\Modules\Pagos\Enums\TipoComprobante;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use LogicException;

/**
 * Comprobante emitido (08.02).
 *
 * Documento inmutable: no se edita ni se elimina. `contenido` es el snapshot
 * de impresión; las entregas original/reimpresión viven en `comprobante_entrega`.
 */
class Comprobante extends Model
{
    protected $table = 'comprobante';

    public const UPDATED_AT = null;

    protected $fillable = [
        'tipo',
        'pago_id',
        'comprobante_origen_id',
        'sucursal_id',
        'paciente_id',
        'numero_correlativo',
        'numero_visible',
        'fecha_emision',
        'usuario_emision_id',
        'contenido',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tipo' => TipoComprobante::class,
            'pago_id' => 'integer',
            'comprobante_origen_id' => 'integer',
            'sucursal_id' => 'integer',
            'paciente_id' => 'integer',
            'fecha_emision' => 'datetime',
            'usuario_emision_id' => 'integer',
            'contenido' => 'array',
            'created_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function (): never {
            throw new LogicException('Los comprobantes son inmutables: no se editan (08.02/RN-006).');
        });

        static::deleting(function (): never {
            throw new LogicException('Los comprobantes no se eliminan; se conservan para auditoría (08.02/RN-006).');
        });
    }

    public function pago(): BelongsTo
    {
        return $this->belongsTo(Pago::class, 'pago_id');
    }

    public function comprobanteOrigen(): BelongsTo
    {
        return $this->belongsTo(self::class, 'comprobante_origen_id');
    }

    public function entregas(): HasMany
    {
        return $this->hasMany(ComprobanteEntrega::class, 'comprobante_id');
    }

    public function scopePorSucursales(Builder $query, array $sucursalIds): Builder
    {
        return $query->whereIn('comprobante.sucursal_id', $sucursalIds);
    }

    public function scopeTipo(Builder $query, TipoComprobante|string $tipo): Builder
    {
        return $query->where('comprobante.tipo', $tipo instanceof TipoComprobante ? $tipo->value : $tipo);
    }
}
