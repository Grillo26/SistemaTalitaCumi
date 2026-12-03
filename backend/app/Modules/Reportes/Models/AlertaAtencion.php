<?php

namespace App\Modules\Reportes\Models;

use App\Models\User;
use App\Modules\Organizacion\Models\Branch;
use App\Modules\Pacientes\Models\Paciente;
use App\Modules\Pacientes\Models\Tutor;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/**
 * Atención de una alerta de próximo pago (09.2/RF-008, RF-014, RN-009).
 *
 * La fila se crea al marcar la alerta como atendida. Si Administración
 * revierte la atención, se conserva la fila con los campos de reversión.
 */
class AlertaAtencion extends Model
{
    protected $table = 'alerta_proximo_pago_atencion';

    protected $fillable = [
        'clave',
        'tipo_alerta',
        'referencia_tipo',
        'referencia_id',
        'sucursal_id',
        'paciente_id',
        'tutor_id',
        'fecha_referencia',
        'estado_snapshot',
        'saldo_snapshot',
        'atendida_en',
        'usuario_id',
        'observacion',
        'revertida_en',
        'revertida_por',
        'motivo_reversion',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'referencia_id' => 'integer',
            'sucursal_id' => 'integer',
            'paciente_id' => 'integer',
            'tutor_id' => 'integer',
            'fecha_referencia' => 'date:Y-m-d',
            'saldo_snapshot' => 'decimal:2',
            'atendida_en' => 'datetime',
            'usuario_id' => 'integer',
            'revertida_en' => 'datetime',
            'revertida_por' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::deleting(function (): never {
            throw new LogicException('Las atenciones de alertas no se eliminan; se revierten con motivo.');
        });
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

    public function revertidaPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'revertida_por');
    }

    public function scopeActivas(Builder $query): Builder
    {
        return $query->whereNotNull('atendida_en')->whereNull('revertida_en');
    }

    public function scopeAtendidas(Builder $query): Builder
    {
        return $query->whereNotNull('atendida_en');
    }
}
