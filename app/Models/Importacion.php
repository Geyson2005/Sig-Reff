<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Importacion extends Model
{
    use HasFactory;

    protected $table = 'importaciones';

    protected $fillable = [
        'codigo',
        'usuario_id',
        'proveedor_id',
        'fecha_importacion',
        'estado',
        'notas',
    ];

    protected function casts(): array
    {
        return [
            'fecha_importacion' => 'date',
        ];
    }

    //Relaciones

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'usuario_id');
    }

    public function proveedor(): BelongsTo
    {
        return $this->belongsTo(Proveedor::class, 'proveedor_id');
    }

    public function detalles(): HasMany
    {
        return $this->hasMany(DetalleImportacion::class, 'importacion_id');
    }

    public function scopeRegistrado($consulta)
    {
        return $consulta->where('estado', 'registrado');
    }
}