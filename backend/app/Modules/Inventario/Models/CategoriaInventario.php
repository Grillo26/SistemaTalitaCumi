<?php

namespace App\Modules\Inventario\Models;

use Database\Factories\CategoriaInventarioFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Categoría global del inventario general (10.1/RF-002).
 *
 * Las categorías no se eliminan: se desactivan.
 */
class CategoriaInventario extends Model
{
    /** @use HasFactory<CategoriaInventarioFactory> */
    use HasFactory;

    protected $table = 'inventario_categoria';

    protected $fillable = [
        'nombre',
        'descripcion',
        'activo',
        'version',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'activo' => 'boolean',
            'version' => 'integer',
        ];
    }

    protected static function newFactory(): CategoriaInventarioFactory
    {
        return CategoriaInventarioFactory::new();
    }

    public function articulos(): HasMany
    {
        return $this->hasMany(ArticuloInventario::class, 'categoria_id');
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
                ->whereRaw('lower(nombre) like ?', [$like])
                ->orWhereRaw('lower(coalesce(descripcion, \'\')) like ?', [$like]);
        });
    }

    public function scopeEstado(Builder $query, ?string $estado): Builder
    {
        return match ($estado) {
            'activo' => $query->where('activo', true),
            'inactivo' => $query->where('activo', false),
            default => $query,
        };
    }
}
