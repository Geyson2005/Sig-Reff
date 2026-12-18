<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RegistroAuditoria extends Model {

  use HasFactory;

  protected $table = 'registros_auditoria';

  public $timestamps = true;

  protected $fillable = [
      'usuario_id',
      'accion',
      'tipo_modelo',
      'modelo_id',
      'producto_id',
      'campo_modificado',
      'valor_anterior',
      'valor_nuevo',
      'direccion_ip',
      'agente_usuario',
  ];

  //Relaciones

  public function usuario(): BelongsTo
  {
      return $this->belongsTo(Usuario::class, 'usuario_id');
  }

  public function producto(): BelongsTo
  {
      return $this->belongsTo(Producto::class, 'producto_id');
  }


  //scopes de auditoria

  public function scopeDelModelo($consulta, string $tipoModelo, int $modeloId)
  {
      return $consulta->where('tipo_modelo', $tipoModelo)->where('modelo_id', $modeloId);
  }

  public function scopePorProducto($consulta, int $productoId)
  {
      return $consulta->where('producto_id', $productoId);
  }

  public function scopePorAccion($consulta, string $accion)
  {
      return $consulta->where('accion', $accion);
  }

}