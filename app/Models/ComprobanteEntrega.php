<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ComprobanteEntrega extends Model
{
    use HasFactory;

    protected $table = 'comprobantes_entrega';

    protected $fillable = [
        'pedido_id',
        'ruta_id',
        'chofer_id',
        'ruta_foto',
        'entregado_en',
        'latitud_gps',
        'longitud_gps',
        'notas',
        'tiene_rechazo_parcial',
        'uuid_cliente',
        'capturado_en',
        'precision_gps_m',
        'motivo_rechazo',
    ];

    protected function casts(): array
    {
        return [
            'entregado_en' => 'datetime',
            'latitud_gps' => 'decimal:7',
            'longitud_gps' => 'decimal:7',
            'tiene_rechazo_parcial' => 'boolean',
            'capturado_en' => 'datetime',
            'precision_gps_m' => 'decimal:1',
        ];
    }

    //Relaciones

    public function pedido(): BelongsTo
    {
        return $this->belongsTo(Pedido::class, 'pedido_id');
    }

    public function ruta(): BelongsTo
    {
        return $this->belongsTo(Ruta::class, 'ruta_id');
    }

    public function chofer(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'chofer_id');
    }

    

    public function scopeConRechazoParcial($consulta)
    {
        return $consulta->where('tiene_rechazo_parcial', true);
    }
}