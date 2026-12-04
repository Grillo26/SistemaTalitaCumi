<?php

namespace App\Modules\Inventario\Models;

use App\Modules\Organizacion\Models\Branch;
use Database\Factories\MaterialStockSucursalFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Stock actual de un material en una sucursal (10.2/RN-003).
 */
class MaterialStockSucursal extends Model
{
    /** @use HasFactory<MaterialStockSucursalFactory> */
    use HasFactory;

    protected $table = 'material_stock_sucursal';

    protected $fillable = [
        'material_id',
        'sucursal_id',
        'stock',
        'version',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'material_id' => 'integer',
            'sucursal_id' => 'integer',
            'stock' => 'integer',
            'version' => 'integer',
        ];
    }

    protected static function newFactory(): MaterialStockSucursalFactory
    {
        return MaterialStockSucursalFactory::new();
    }

    public function material(): BelongsTo
    {
        return $this->belongsTo(MaterialDidactico::class, 'material_id');
    }

    public function sucursal(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'sucursal_id');
    }
}
