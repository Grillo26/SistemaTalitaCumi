<?php

namespace App\Modules\Inventario\Models;

use App\Models\User;
use App\Modules\Inventario\Enums\EstadoArticulo;
use Database\Factories\ConteoInventarioFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Conteo histórico del inventario general (10.1/RF-004, RF-005).
 *
 * Es inmutable. Una baja se registra como un conteo con estado `de_baja`
 * y motivo obligatorio.
 */
class ConteoInventario extends Model
{
    /** @use HasFactory<ConteoInventarioFactory> */
    use HasFactory;

    protected $table = 'inventario_conteo';

    protected $fillable = [
        'articulo_id',
        'cantidad',
        'estado',
        'fecha',
        'observaciones',
        'motivo',
        'usuario_id',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'cantidad' => 'integer',
            'fecha' => 'date:Y-m-d',
            'created_at' => 'datetime',
        ];
    }

    protected static function newFactory(): ConteoInventarioFactory
    {
        return ConteoInventarioFactory::new();
    }

    public function articulo(): BelongsTo
    {
        return $this->belongsTo(ArticuloInventario::class, 'articulo_id');
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'usuario_id');
    }

    public function getEsBajaAttribute(): bool
    {
        return $this->estado === 'de_baja';
    }

    public function getTipoAttribute(): string
    {
        return $this->es_baja ? 'baja' : 'conteo';
    }

    public function getEstadoLabelAttribute(): string
    {
        return EstadoArticulo::tryFrom((string) $this->estado)?->label()
            ?? (string) $this->estado;
    }
}
