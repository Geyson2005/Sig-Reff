<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Camion extends Model
{
    use HasFactory;

    protected $table = 'camiones';

    protected $fillable = [
        'placa',
        'marca',
        'chofer_predeterminado_id',
        'peso_maximo_kg',
        'volumen_maximo_m3',
        'estado',
    ];

    protected function casts(): array
    {
        return [
            'peso_maximo_kg' => 'decimal:2',
            'volumen_maximo_m3' => 'decimal:3',
        ];
    }

    //Relaciones

    public function choferPredeterminado(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'chofer_predeterminado_id');
    }

    public function rutas(): HasMany
    {
        return $this->hasMany(Ruta::class, 'camion_id');
    }

    public function scopeDisponible($consulta)
    {
        return $consulta->where('estado', 'disponible');
    }
}