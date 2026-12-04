<?php

namespace App\Modules\Inventario\Models;

use Database\Factories\VentaMaterialDetalleFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Línea inmutable de una venta de materiales (10.3/RF-008).
 */
class VentaMaterialDetalle extends Model
{
    /** @use HasFactory<VentaMaterialDetalleFactory> */
    use HasFactory;

    protected $table = 'venta_material_detalle';

    public $timestamps = true;

    public const UPDATED_AT = null;

    protected $fillable = [
        'venta_material_id',
        'material_id',
        'nombre_snapshot',
        'precio_unitario',
        'cantidad',
        'subtotal',
        'created_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'venta_material_id' => 'integer',
            'material_id' => 'integer',
            'precio_unitario' => 'decimal:2',
            'cantidad' => 'integer',
            'subtotal' => 'decimal:2',
            'created_at' => 'datetime',
        ];
    }

    protected static function newFactory(): VentaMaterialDetalleFactory
    {
        return VentaMaterialDetalleFactory::new();
    }

    public function venta(): BelongsTo
    {
        return $this->belongsTo(VentaMaterial::class, 'venta_material_id');
    }

    public function material(): BelongsTo
    {
        return $this->belongsTo(MaterialDidactico::class, 'material_id');
    }
}
