<?php

namespace App\Modules\Inventario\Models;

use App\Models\User;
use App\Modules\Inventario\Enums\TipoMovimientoStock;
use App\Modules\Organizacion\Models\Branch;
use Database\Factories\MaterialStockMovimientoFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Movimiento inmutable de stock de un material (10.2/RF-005).
 */
class MaterialStockMovimiento extends Model
{
    /** @use HasFactory<MaterialStockMovimientoFactory> */
    use HasFactory;

    protected $table = 'material_stock_movimiento';

    public $timestamps = true;

    public const UPDATED_AT = null;

    protected $fillable = [
        'material_id',
        'sucursal_id',
        'tipo',
        'cantidad',
        'stock_anterior',
        'stock_nuevo',
        'motivo',
        'referencia_tipo',
        'referencia_id',
        'usuario_id',
        'created_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'material_id' => 'integer',
            'sucursal_id' => 'integer',
            'cantidad' => 'integer',
            'stock_anterior' => 'integer',
            'stock_nuevo' => 'integer',
            'referencia_id' => 'integer',
            'usuario_id' => 'integer',
            'created_at' => 'datetime',
        ];
    }

    protected static function newFactory(): MaterialStockMovimientoFactory
    {
        return MaterialStockMovimientoFactory::new();
    }

    public function material(): BelongsTo
    {
        return $this->belongsTo(MaterialDidactico::class, 'material_id');
    }

    public function sucursal(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'sucursal_id');
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'usuario_id');
    }

    public function getTipoLabelAttribute(): string
    {
        return TipoMovimientoStock::tryFrom((string) $this->tipo)?->label() ?? (string) $this->tipo;
    }

    public function getEsEntradaAttribute(): bool
    {
        return (int) $this->cantidad > 0;
    }
}
