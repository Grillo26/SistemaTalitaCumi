<?php

namespace App\Modules\Inventario\Models;

use App\Modules\Inventario\Enums\EstadoArticulo;
use App\Modules\Organizacion\Models\Branch;
use Database\Factories\ArticuloInventarioFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Artículo del inventario general por sucursal (10.1/RF-001).
 *
 * Solo guarda el conteo vigente. El historial vive en `inventario_conteo`.
 */
class ArticuloInventario extends Model
{
    /** @use HasFactory<ArticuloInventarioFactory> */
    use HasFactory;

    protected $table = 'inventario_general';

    protected $fillable = [
        'sucursal_id',
        'categoria_id',
        'nombre',
        'descripcion',
        'unidad',
        'cantidad',
        'estado',
        'ultimo_conteo',
        'version',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'cantidad' => 'integer',
            'ultimo_conteo' => 'date:Y-m-d',
            'version' => 'integer',
        ];
    }

    protected static function newFactory(): ArticuloInventarioFactory
    {
        return ArticuloInventarioFactory::new();
    }

    public function sucursal(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'sucursal_id');
    }

    public function categoria(): BelongsTo
    {
        return $this->belongsTo(CategoriaInventario::class, 'categoria_id');
    }

    public function conteos(): HasMany
    {
        return $this->hasMany(ConteoInventario::class, 'articulo_id');
    }

    public function getEstadoLabelAttribute(): string
    {
        return EstadoArticulo::tryFrom((string) $this->estado)?->label()
            ?? (string) $this->estado;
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
        if ($estado === null || $estado === '') {
            return $query;
        }

        return $query->where('estado', $estado);
    }

    public function scopeFaltantes(Builder $query, bool $faltantes): Builder
    {
        if (! $faltantes) {
            return $query;
        }

        return $query
            ->where('estado', '<>', 'de_baja')
            ->where(function (Builder $query): void {
                $query
                    ->where('cantidad', 0)
                    ->orWhere('estado', 'danado');
            });
    }
}
