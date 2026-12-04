<?php

namespace App\Modules\Inventario\Models;

use App\Models\User;
use App\Modules\Inventario\Enums\EstadoVentaMaterial;
use App\Modules\Organizacion\Models\Branch;
use App\Modules\Pacientes\Models\Paciente;
use App\Modules\Pacientes\Models\Tutor;
use App\Modules\Pagos\Models\Pago;
use Database\Factories\VentaMaterialFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Venta de materiales (10.3).
 *
 * No se elimina: se anula. La venta se crea y paga en una transacción.
 */
class VentaMaterial extends Model
{
    /** @use HasFactory<VentaMaterialFactory> */
    use HasFactory;

    protected $table = 'venta_material';

    protected $fillable = [
        'sucursal_id',
        'paciente_id',
        'tutor_id',
        'comprador_nombre',
        'total',
        'estado',
        'fecha_venta',
        'grupo_pago_id',
        'clave_idempotencia',
        'hash_solicitud',
        'usuario_id',
        'anulada_en',
        'anulada_por',
        'motivo_anulacion',
        'observaciones_anulacion',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sucursal_id' => 'integer',
            'paciente_id' => 'integer',
            'tutor_id' => 'integer',
            'total' => 'decimal:2',
            'estado' => EstadoVentaMaterial::class,
            'fecha_venta' => 'date:Y-m-d',
            'usuario_id' => 'integer',
            'anulada_en' => 'datetime',
            'anulada_por' => 'integer',
        ];
    }

    protected static function newFactory(): VentaMaterialFactory
    {
        return VentaMaterialFactory::new();
    }

    public function sucursal(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'sucursal_id');
    }

    public function paciente(): BelongsTo
    {
        return $this->belongsTo(Paciente::class, 'paciente_id');
    }

    public function tutor(): BelongsTo
    {
        return $this->belongsTo(Tutor::class, 'tutor_id');
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'usuario_id');
    }

    public function anuladaPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'anulada_por');
    }

    public function detalles(): HasMany
    {
        return $this->hasMany(VentaMaterialDetalle::class, 'venta_material_id');
    }

    public function pagos(): HasMany
    {
        return $this->hasMany(Pago::class, 'venta_material_id');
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
                ->whereRaw('cast(venta_material.id as text) like ?', [$like])
                ->orWhereRaw('lower(coalesce(venta_material.comprador_nombre, \'\')) like ?', [$like])
                ->orWhereHas('paciente', static function (Builder $paciente) use ($like): void {
                    $paciente
                        ->whereRaw('lower(paciente.nombre) like ?', [$like])
                        ->orWhereRaw('lower(paciente.apellido_paterno) like ?', [$like])
                        ->orWhereRaw('lower(coalesce(paciente.apellido_materno, \'\')) like ?', [$like])
                        ->orWhereRaw('lower(coalesce(paciente.codigo, \'\')) like ?', [$like]);
                });
        });
    }

    public function scopeEstado(Builder $query, ?string $estado): Builder
    {
        return $estado === null || $estado === ''
            ? $query
            : $query->where('venta_material.estado', $estado);
    }

    public function scopeSucursal(Builder $query, ?int $sucursalId): Builder
    {
        return $sucursalId === null
            ? $query
            : $query->where('venta_material.sucursal_id', $sucursalId);
    }

    public function scopePaciente(Builder $query, ?int $pacienteId): Builder
    {
        return $pacienteId === null
            ? $query
            : $query->where('venta_material.paciente_id', $pacienteId);
    }

    public function scopeMaterial(Builder $query, ?int $materialId): Builder
    {
        return $materialId === null
            ? $query
            : $query->whereHas('detalles', static fn (Builder $detalle): Builder => $detalle
                ->where('material_id', $materialId));
    }

    public function scopePeriodo(Builder $query, ?string $desde, ?string $hasta): Builder
    {
        if ($desde !== null && $desde !== '') {
            $query->whereDate('venta_material.fecha_venta', '>=', $desde);
        }

        if ($hasta !== null && $hasta !== '') {
            $query->whereDate('venta_material.fecha_venta', '<=', $hasta);
        }

        return $query;
    }
}
