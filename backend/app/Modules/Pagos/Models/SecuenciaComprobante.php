<?php

namespace App\Modules\Pagos\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Contador de comprobantes de anulación por sucursal (08.02/RN-008).
 */
class SecuenciaComprobante extends Model
{
    protected $table = 'secuencia_comprobante';

    protected $primaryKey = 'sucursal_id';

    public $incrementing = false;

    public $timestamps = false;

    protected $fillable = [
        'sucursal_id',
        'tipo',
        'ultimo_numero',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sucursal_id' => 'integer',
            'ultimo_numero' => 'integer',
        ];
    }
}
