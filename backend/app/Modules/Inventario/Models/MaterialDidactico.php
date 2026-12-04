<?php

namespace App\Modules\Inventario\Models;

use Database\Factories\MaterialDidacticoFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Material didáctico del catálogo global (10.2).
 *
 * El precio es global y el stock se controla por sucursal.
 */
class MaterialDidactico extends Model
{
    /** @use HasFactory<MaterialDidacticoFactory> */
    use HasFactory;

    protected $table = 'material_didactico';

    protected $fillable = [
        'categoria_id',
        'nombre',
        'descripcion',
        'precio',
        'stock_minimo',
        'activo',
        'version',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'categoria_id' => 'integer',
            'precio' => 'decimal:2',
            'stock_minimo' => 'integer',
            'activo' => 'boolean',
            'version' => 'integer',
        ];
    }

    protected static function newFactory(): MaterialDidacticoFactory
    {
        return MaterialDidacticoFactory::new();
    }

    public function categoria(): BelongsTo
    {
        return $this->belongsTo(MaterialCategoria::class, 'categoria_id');
    }

    public function stocks(): HasMany
    {
        return $this->hasMany(MaterialStockSucursal::class, 'material_id');
    }

    public function precios(): HasMany
    {
        return $this->hasMany(MaterialPrecioHistorial::class, 'material_id');
    }

    public function movimientos(): HasMany
    {
        return $this->hasMany(MaterialStockMovimiento::class, 'material_id');
    }

    public function getEstadoAttribute(): string
    {
        return $this->activo ? 'activo' : 'inactivo';
    }

    public function scopeBuscar(Builder $query, ?string $term): Builder
    {
        $term = trim((string) $term);

        if ($term === '') {
            return $query;
        }

        $like = '%'.mb_strtolower($term).'%';

        return $query->where(function (Builder $query) use ($like): void {
            $query
                ->whereRaw('lower(material_didactico.nombre) like ?', [$like])
                ->orWhereRaw('lower(coalesce(material_didactico.descripcion, \'\')) like ?', [$like]);
        });
    }

    public function scopeCategoria(Builder $query, ?int $categoriaId): Builder
    {
        return $categoriaId === null
            ? $query
            : $query->where('material_didactico.categoria_id', $categoriaId);
    }

    public function scopeEstado(Builder $query, ?string $estado): Builder
    {
        return match ($estado) {
            'activo' => $query->where('material_didactico.activo', true),
            'inactivo' => $query->where('material_didactico.activo', false),
            default => $query,
        };
    }
}
