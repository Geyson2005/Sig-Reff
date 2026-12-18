<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Proveedor extends Model
{
    use HasFactory;

    protected $table = 'proveedores';

    protected $fillable = [
        'razon_social',
        'ruc',
        'nombre_contacto',
        'telefono',
        'direccion',
        'esta_activo',
    ];

    protected function casts(): array
    {
        return [
            'esta_activo' => 'boolean',
        ];
    }

    public function importaciones(): HasMany
    {
        return $this->hasMany(Importacion::class, 'proveedor_id');
    }

    public function scopeActivo($consulta)
    {
        return $consulta->where('esta_activo', true);
    }
}