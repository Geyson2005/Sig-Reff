<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PedidoPendiente extends Model
{
    use HasFactory;

    protected $table = 'pedidos_pendientes';

    public const ETIQUETAS_ESTADO = [
        'pendiente' => 'Pendiente',
        'reprogramado' => 'Reprogramado',
        'cancelado' => 'Cancelado',
    ];

    protected $fillable = [
        'detalle_pedido_id',
        'producto_id',
        'cliente_id',
        'cantidad_pendiente',
        'estado',
        'pedido_reprogramado_id',
    ];

    protected function casts(): array
    {
        return [
            'cantidad_pendiente' => 'integer',
        ];
    }

    // --- Relaciones ---

    public function detallePedido(): BelongsTo
    {
        return $this->belongsTo(DetallePedido::class, 'detalle_pedido_id');
    }

    public function producto(): BelongsTo
    {
        return $this->belongsTo(Producto::class);
    }

    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class);
    }

    public function pedidoReprogramado(): BelongsTo
    {
        return $this->belongsTo(Pedido::class, 'pedido_reprogramado_id');
    }

    // --- Scopes y etiquetas ---

    public function scopePendiente($consulta)
    {
        return $consulta->where('estado', 'pendiente');
    }

    public function getEtiquetaEstadoAttribute(): string
    {
        return self::ETIQUETAS_ESTADO[$this->estado] ?? (string) $this->estado;
    }
}
