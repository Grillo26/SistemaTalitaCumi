<?php

namespace App\Modules\Pagos\Models;

use App\Models\User;
use App\Modules\Pagos\Enums\TipoEntregaComprobante;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/**
 * Entrega de un comprobante (append-only, 08.02/RF-005/RF-006).
 */
class ComprobanteEntrega extends Model
{
    protected $table = 'comprobante_entrega';

    public const UPDATED_AT = null;

    protected $fillable = [
        'comprobante_id',
        'tipo',
        'usuario_id',
        'entregado_en',
        'ip',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'comprobante_id' => 'integer',
            'tipo' => TipoEntregaComprobante::class,
            'usuario_id' => 'integer',
            'entregado_en' => 'datetime',
            'created_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function (): never {
            throw new LogicException('Las entregas de comprobantes son append-only.');
        });

        static::deleting(function (): never {
            throw new LogicException('Las entregas de comprobantes no se eliminan.');
        });
    }

    public function comprobante(): BelongsTo
    {
        return $this->belongsTo(Comprobante::class, 'comprobante_id');
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'usuario_id');
    }
}
