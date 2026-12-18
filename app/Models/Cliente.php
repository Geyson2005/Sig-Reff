<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Cliente extends Model
{
    use HasFactory;

    protected $table = 'clientes';

        protected $fillable = [
            'razon_social',
            'ruc',
            'direccion',
            'latitud',
            'longitud',
            'telefono',
            'numero_whatsapp',
            'esta_activo',
        ];

        protected function casts(): array
        {
            return [
                'latitud' => 'decimal:7',
                'longitud' => 'decimal:7',
                'esta_activo' => 'boolean',
            ];
        }

        //Relaciones

        public function pedidos(): HasMany
        {
            return $this->hasMany(Pedido::class, 'cliente_id');
        }

        public function pedidosPendientes(): HasMany
        {
            return $this->hasMany(PedidoPendiente::class, 'cliente_id');
        }

        //Scopes
        
        public function scopeActivo($consulta)
        {
            return $consulta->where('esta_activo', true);
        }
    }