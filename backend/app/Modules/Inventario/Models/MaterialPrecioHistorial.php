<?php

namespace App\Modules\Inventario\Models;

use App\Models\User;
use Database\Factories\MaterialPrecioHistorialFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Historial inmutable de precios (10.2/RF-004, RN-002).
 */
class MaterialPrecioHistorial extends Model
{
    /** @use HasFactory<MaterialPrecioHistorialFactory> */
    use HasFactory;

    protected $table = 'material_precio_historial';

    public $timestamps = true;

    public const UPDATED_AT = null;

    protected $fillable = [
        'material_id',
        'precio_anterior',
        'precio_nuevo',
        'vigente_desde',
        'motivo',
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
            'precio_anterior' => 'decimal:2',
            'precio_nuevo' => 'decimal:2',
            'vigente_desde' => 'date:Y-m-d',
            'usuario_id' => 'integer',
            'created_at' => 'datetime',
        ];
    }

    protected static function newFactory(): MaterialPrecioHistorialFactory
    {
        return MaterialPrecioHistorialFactory::new();
    }

    public function material(): BelongsTo
    {
        return $this->belongsTo(MaterialDidactico::class, 'material_id');
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'usuario_id');
    }
}
