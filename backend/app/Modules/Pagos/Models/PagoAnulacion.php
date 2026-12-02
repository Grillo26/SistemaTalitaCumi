<?php

namespace App\Modules\Pagos\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use LogicException;

/**
 * Registro 1:1 de la anulación de un pago (08.04/RF-001, RF-009, RF-016,
 * RN-008, RN-011).
 *
 * Documento inmutable: no se edita ni se elimina. El estado del pago vive en
 * `pago`; esta tabla conserva motivo, observaciones, snapshots de saldo y la
 * imputación a caja.
 */
class PagoAnulacion extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'pago_anulacion';

    protected $fillable = [
        'pago_id',
        'sucursal_id',
        'paciente_id',
        'paciente_codigo_snapshot',
        'motivo_id',
        'motivo_codigo_snapshot',
        'motivo_nombre_snapshot',
        'observaciones',
        'usuario_id',
        'usuario_nombre_snapshot',
        'anulado_en',
        'fecha_imputacion',
        'es_ajuste',
        'caja_id',
        'caja_estado_snapshot',
        'saldo_antes',
        'saldo_despues',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'pago_id' => 'integer',
            'sucursal_id' => 'integer',
            'paciente_id' => 'integer',
            'motivo_id' => 'integer',
            'usuario_id' => 'integer',
            'anulado_en' => 'datetime',
            'fecha_imputacion' => 'date:Y-m-d',
            'es_ajuste' => 'boolean',
            'caja_id' => 'integer',
            'saldo_antes' => 'decimal:2',
            'saldo_despues' => 'decimal:2',
            'created_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function (): never {
            throw new LogicException('Las anulaciones de pago son inmutables: no se editan ni se eliminan (08.04/RN-008).');
        });

        static::deleting(function (): never {
            throw new LogicException('Las anulaciones de pago no se eliminan; se conservan para auditoría (08.04/RN-008).');
        });
    }

    public function pago(): BelongsTo
    {
        return $this->belongsTo(Pago::class, 'pago_id');
    }

    public function motivo(): BelongsTo
    {
        return $this->belongsTo(MotivoAnulacion::class, 'motivo_id');
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'usuario_id');
    }

    public function caja(): BelongsTo
    {
        return $this->belongsTo(Caja::class, 'caja_id');
    }

    public function comprobanteAnulacion(): HasOne
    {
        return $this->hasOne(Comprobante::class, 'pago_id', 'pago_id')
            ->where('comprobante.tipo', 'anulacion');
    }

    public function scopePorSucursales(Builder $query, array $sucursalIds): Builder
    {
        return $query->whereIn('pago_anulacion.sucursal_id', $sucursalIds);
    }
}
