<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Producto extends Model
{
    use HasFactory;

    protected $table = 'productos';

    protected $fillable = [
        'sku',
        'nombre',
        'categoria_id',
        'unidad_id',
        'peso_unitario_kg',
        'volumen_unitario_m3',
        'descripcion',
        'existencias_actuales',
        'existencias_comprometidas',
        'existencias_minimas',
        'esta_activo',
    ];

    protected function casts(): array
    {
        return [
            'peso_unitario_kg' => 'decimal:3',
            'volumen_unitario_m3' => 'decimal:4',
            'existencias_actuales' => 'integer',
            'existencias_comprometidas' => 'integer',
            'existencias_minimas' => 'integer',
            'esta_activo' => 'boolean',
        ];
    }

    //Relaciones

    public function categoria(): BelongsTo
    {
        return $this->belongsTo(Categoria::class, 'categoria_id');
    }

    public function unidad(): BelongsTo
    {
        return $this->belongsTo(Unidad::class, 'unidad_id');
    }

    public function detallesImportacion(): HasMany
    {
        return $this->hasMany(DetalleImportacion::class, 'producto_id');
    }

    public function detallesPedido(): HasMany
    {
        return $this->hasMany(DetallePedido::class, 'producto_id');
    }

    public function registrosAuditoria(): HasMany
    {
        return $this->hasMany(RegistroAuditoria::class, 'producto_id');
    }

    public function pedidosPendientes(): HasMany
    {
        return $this->hasMany(PedidoPendiente::class, 'producto_id');
    }


    public function getExistenciasDisponiblesAttribute(): int
    {
        return max(0, $this->existencias_actuales - $this->existencias_comprometidas);
    }

    public function tieneExistenciasSuficientes(int $cantidad): bool
    {
        return $this->existencias_disponibles >= $cantidad;
    }

    public function scopeActivo($consulta)
    {
        return $consulta->where('esta_activo', true);
    }

    public function scopeExistenciasBajas($consulta)
    {
        return $consulta->whereColumn('existencias_actuales', '<=', 'existencias_minimas');
    }

    public function scopePorCategoria($consulta, $categoriaId)
    {
      return $consulta->where('categoria_id', $categoriaId);
    }

}