<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DetallePedido extends Model
{
    use HasFactory;

    protected $table = 'detalles_pedido';

    protected $fillable = [
        'pedido_id',
        'producto_id',
        'cantidad_solicitada',
        'cantidad_comprometida',
        'cantidad_entregada',
        'cantidad_rechazada',
        'texto_original',
        'cantidad_reingresada',
        'reingresado_en',
        'reingresado_por',
        'nota_reingreso',
    ];

    protected function casts(): array
    {
        return [
            'cantidad_solicitada' => 'integer',
            'cantidad_comprometida' => 'integer',
            'cantidad_entregada' => 'integer',
            'cantidad_rechazada' => 'integer',
            'cantidad_reingresada' => 'integer',
            'reingresado_en' => 'datetime',
        ];
    }

    // --- Relaciones ---

    public function pedido(): BelongsTo
    {
        return $this->belongsTo(Pedido::class, 'pedido_id');
    }

    public function producto(): BelongsTo
    {
        return $this->belongsTo(Producto::class, 'producto_id');
    }

    public function responsableReingreso(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'reingresado_por');
    }

    public function pedidosPendientes(): HasMany
    {
        return $this->hasMany(PedidoPendiente::class, 'detalle_pedido_id');
    }

    // --- Lógica RF.14: unidades pendientes de esta línea ---
    public function getCantidadPendienteAttribute(): int
    {
        return max(0, $this->cantidad_comprometida - $this->cantidad_entregada - $this->cantidad_rechazada);
    }
}