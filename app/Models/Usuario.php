<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class Usuario extends Authenticatable
{
    protected $table = 'usuarios';

    use HasFactory, Notifiable;

    protected $fillable = [
        'nombre',
        'email',
        'password',
        'rol',
        'telefono',
        'esta_activo',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'esta_activo' => 'boolean',
        ];
    }

    //Relaciones

    public function registrosAuditoria(): HasMany
    {
        return $this->hasMany(RegistroAuditoria::class, 'usuario_id');
    }

    public function importaciones(): HasMany
    {
        return $this->hasMany(Importacion::class, 'usuario_id');
    }

    public function pedidosAprobados(): HasMany
    {
        return $this->hasMany(Pedido::class, 'aprobado_por');
    }

    public function rutasComoChofer(): HasMany
    {
        return $this->hasMany(Ruta::class, 'chofer_id');
    }

    //Scopes y Helpers de rol
    
    public function esGerencia(): bool
    {
        return $this->rol ==='gerencia';
    }

    public function esEncargado(): bool
    {
        return $this->rol ==='encargado';
    }

    public function esChofer(): bool
    {
        return $this->rol ==='chofer';
    }

    public function scopeActivo($consulta)
    {
        return $consulta->where('esta_activo', true);
    }

    public function scopeChoferes($consulta)
    {
        return $consulta->where('rol', 'chofer');
    }



}
