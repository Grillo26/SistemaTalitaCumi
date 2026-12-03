<?php

namespace App\Modules\Pagos\Models;

use App\Models\User;
use App\Modules\Pagos\Enums\EstadoCuotaPago;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Imputación de un pago a una cuota (08.05/RF-006, RN-004).
 *
 * La anulación del pago marca la imputación como anulada; no se borra.
 */
class CuotaPago extends Model
{
    protected $table = 'cuota_pago';

    protected $fillable = [
        'cuota_id',
        'pago_id',
        'monto',
        'estado',
        'anulado_en',
        'anulado_por',
        'motivo_anulacion',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'cuota_id' => 'integer',
            'pago_id' => 'integer',
            'monto' => 'decimal:2',
            'estado' => EstadoCuotaPago::class,
            'anulado_en' => 'datetime',
            'anulado_por' => 'integer',
        ];
    }

    public function cuota(): BelongsTo
    {
        return $this->belongsTo(Cuota::class, 'cuota_id');
    }

    public function pago(): BelongsTo
    {
        return $this->belongsTo(Pago::class, 'pago_id');
    }

    public function anuladoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'anulado_por');
    }
}
