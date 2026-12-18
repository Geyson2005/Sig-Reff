<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Ruta extends Model
{
    use HasFactory;

    public const ETIQUETAS_ESTADO = [
        'planificada' => 'Planificada',
        'en_curso' => 'En curso',
        'completada' => 'Completada',
        'cancelado' => 'Cancelada',
    ];

    protected $table = 'rutas';

    protected $fillable = [
        'codigo',
        'camion_id',
        'chofer_id',
        'fecha_ruta',
        'estado',
        'peso_actual_kg',
        'volumen_actual_m3',
        'iniciado_en',
        'completado_en',
    ];

    protected function casts(): array
    {
        return [
            'fecha_ruta' => 'date',
            'peso_actual_kg' => 'decimal:2',
            'volumen_actual_m3' => 'decimal:3',
            'iniciado_en' => 'datetime',
            'completado_en' => 'datetime',
        ];
    }

    protected static function boot()
    {
        parent::boot();

        static::creating(function (Ruta $ruta) {
            if (empty($ruta->codigo)) {
                $ruta->codigo = 'RUT-' . now()->format('Y') . '-' . Str::padLeft((string) (static::whereYear('created_at', now()->year)->count() + 1), 4, '0');
            }
        });
    }

    // --- Relaciones ---

    public function camion(): BelongsTo
    {
        return $this->belongsTo(Camion::class, 'camion_id');
    }

    public function chofer(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'chofer_id');
    }

    public function pedidosRuta(): HasMany
    {
        return $this->hasMany(PedidoRuta::class, 'ruta_id');
    }

    public function pedidos(): BelongsToMany
    {
        return $this->belongsToMany(Pedido::class, 'pedidos_ruta')
            ->withPivot(['orden_secuencia', 'estado_entrega'])
            ->withTimestamps();
    }

    public function comprobantesEntrega(): HasMany
    {
        return $this->hasMany(ComprobanteEntrega::class, 'ruta_id');
    }

    // --- Scopes y etiquetas ---

    public function scopeActivo($consulta)
    {
        return $consulta->whereIn('estado', ['planificada', 'en_curso']);
    }

    public function getEtiquetaEstadoAttribute(): string
    {
        return self::ETIQUETAS_ESTADO[$this->estado] ?? (string) $this->estado;
    }

    // --- Porcentaje de ocupación con los acumuladores guardados (solo para listados) ---

    public function getPorcentajePesoAttribute(): float
    {
        if ((float) $this->camion->peso_maximo_kg <= 0) {
            return 0;
        }

        return round(((float) $this->peso_actual_kg / (float) $this->camion->peso_maximo_kg) * 100, 1);
    }

    public function getPorcentajeVolumenAttribute(): float
    {
        if ((float) $this->camion->volumen_maximo_m3 <= 0) {
            return 0;
        }

        return round(((float) $this->volumen_actual_m3 / (float) $this->camion->volumen_maximo_m3) * 100, 1);
    }

    public function admiteCarga(float $pesoAdicional, float $volumenAdicional): bool
    {
        $pesoNuevo = (float) $this->peso_actual_kg + $pesoAdicional;
        $volumenNuevo = (float) $this->volumen_actual_m3 + $volumenAdicional;

        return $pesoNuevo <= (float) $this->camion->peso_maximo_kg
            && $volumenNuevo <= (float) $this->camion->volumen_maximo_m3;
    }
}