<?php

namespace App\Modules\Pagos\Models;

use App\Models\User;
use App\Modules\Pagos\Enums\TipoEntregaActa;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/**
 * Entrega del acta de cierre (append-only, 08.03/RF-013).
 */
class CajaCierreEntrega extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'caja_cierre_entrega';

    protected $fillable = [
        'cierre_id',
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
            'cierre_id' => 'integer',
            'tipo' => TipoEntregaActa::class,
            'usuario_id' => 'integer',
            'entregado_en' => 'datetime',
            'created_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function (): never {
            throw new LogicException('Las entregas de acta son append-only.');
        });

        static::deleting(function (): never {
            throw new LogicException('Las entregas de acta no se eliminan.');
        });
    }

    public function cierre(): BelongsTo
    {
        return $this->belongsTo(CajaCierre::class, 'cierre_id');
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'usuario_id');
    }
}
