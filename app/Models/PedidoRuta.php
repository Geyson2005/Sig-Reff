<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PedidoRuta extends Model
{

    public const ETIQUETAS_ENTREGA = [
        'pendiente' => 'Pendiente',
        'entregado' => 'Entregado',
        'entrega_parcial' => 'Entrega parcial',
        'rechazado' => 'Rechazada',
    ];

    use HasFactory;

    protected $table = 'pedidos_ruta';

    protected $fillable = [
        'ruta_id',
        'pedido_id',
        'orden_secuencia',
        'estado_entrega',
        'entregado_en',
    ];

    //relaciones
    public function casts(): array
    {
        return [
            'orden_secuencia' => 'integer',
            'entregado_en' => 'datetime',
        ];
    }

    //relaciones

    public function ruta(): BelongsTo
    {
        return $this->belongsTo(Ruta::class, 'ruta_id');
    }

    public function pedido(): BelongsTo
    {
        return $this->belongsTo(Pedido::class, 'pedido_id');
    }
}