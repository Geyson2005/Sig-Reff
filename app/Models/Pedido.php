<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;
use App\Support\Carga;

class Pedido extends Model
{
    use HasFactory;

    protected $table = 'pedidos';

    public const ETIQUETAS_ESTADO = [
        'pendiente_revision' => 'Pendiente de revisión',
        'aprobado' => 'Aprobado',
        'rechazado' => 'Rechazado',
        'en_ruta' => 'En ruta',
        'entrega_parcial' => 'Entrega parcial',
        'entregado' => 'Entregado',
        'cancelado' => 'Cancelado',
    ];

    public const ETIQUETAS_ORIGEN = [
        'whatsapp_ocr' => 'WhatsApp (imagen o PDF)',
        'whatsapp_nlp' => 'WhatsApp (texto)',
        'manual' => 'Registro manual',
    ];

    protected $fillable = [
        'codigo',
        'cliente_id',
        'creado_por',
        'origen',
        'mensaje_origen_id',
        'estado',
        'notas',
        'requiere_revision_manual',
        'ruta_archivo_original',
        'mime_archivo_original',
        'texto_original_ocr',
        'duracion_ocr_ms',
        'lineas_sin_coincidencia',
        'aprobado_por',
        'aprobado_en',
        'motivo_rechazo',
        'rechazado_por',
        'rechazado_en',
        'latitud_entrega',
        'longitud_entrega',
    ];

    protected function casts(): array
    {
        return [
            'aprobado_en' => 'datetime',
            'rechazado_en' => 'datetime',
            'requiere_revision_manual' => 'boolean',
            'lineas_sin_coincidencia' => 'array',
            'duracion_ocr_ms' => 'integer',
            'latitud_entrega' => 'decimal:7',
            'longitud_entrega' => 'decimal:7',
        ];
    }

    protected static function boot()
    {
        parent::boot();

        static::creating(function (Pedido $pedido) {
            if (empty($pedido->codigo)) {
                $pedido->codigo = 'PED-' . now()->format('Y') . '-' . Str::padLeft((string) (static::whereYear('created_at', now()->year)->count() + 1), 4, '0');
            }
        });
    }

    protected static function booted(): void
    {
        static::updated(function (Pedido $pedido) {
            if ($pedido->wasChanged('estado') && $pedido->estado === 'rechazado') {
                app(\App\Services\ServicioPedidoPendiente::class)->liberarPor($pedido);
            }
        });
    }

    // --- Relaciones ---

    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class, 'cliente_id');
    }

    public function detalles(): HasMany
    {
        return $this->hasMany(DetallePedido::class, 'pedido_id');
    }

    public function creador(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'creado_por');
    }

    public function aprobador(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'aprobado_por');
    }

    public function rechazador(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'rechazado_por');
    }

    public function pedidosRuta(): HasMany
    {
        return $this->hasMany(PedidoRuta::class, 'pedido_id');
    }

    public function comprobantesEntrega(): HasMany
    {
        return $this->hasMany(ComprobanteEntrega::class, 'pedido_id');
    }

    // --- Etiquetas legibles ---

    public function getEtiquetaEstadoAttribute(): string
    {
        return self::ETIQUETAS_ESTADO[$this->estado] ?? (string) $this->estado;
    }

    public function getEtiquetaOrigenAttribute(): string
    {
        return self::ETIQUETAS_ORIGEN[$this->origen] ?? (string) $this->origen;
    }

    // --- Scopes (RF.04, RF.08, RF.13) ---

    public function scopePendienteRevision($consulta)
    {
        return $consulta->where('estado', 'pendiente_revision');
    }

    public function scopeAprobado($consulta)
    {
        return $consulta->where('estado', 'aprobado');
    }

    public function scopeEntregadoParcialmente($consulta)
    {
        return $consulta->where('estado', 'entrega_parcial');
    }

    public function scopeDeRegistroManual($consulta)
    {
        return $consulta->where('origen', 'manual');
    }

    public function scopeRequiereRevisionManual($consulta)
    {
        return $consulta->where('requiere_revision_manual', true);
    }

    public function unidadesCarga(): array
    {
        $peso = 0;
        $volumen = 0;

        foreach ($this->detalles as $detalle){
            $cantidad = (int) $detalle->cantidad_comprometida;

            if ($cantidad <= 0 || $detalle->producto === null) {
                continue;
            }

            $peso += $cantidad * Carga::unidadesPeso($detalle->producto->peso_unitario_kg);
            $volumen += $cantidad * Carga::unidadesVolumen($detalle->producto->volumen_unitario_m3);
        }

        return [
            'peso' => $peso,
            'volumen' => $volumen
        ];
    }

    public function getPesoTotalKgAttribute(): float
    {
        return Carga::pesoKg($this->unidadesCarga()['peso']);
    }

    public function getVolumenTotalM3Attribute(): float
    {
        return Carga::volumenM3($this->unidadesCarga()['volumen']);
    }

    public function getCoordenadasMapaAttribute(): ?array
    {
        $candidatos = [
            [$this->latitud_entrega, $this->longitud_entrega],
            [$this->cliente?->latitud, $this->cliente?->longitud],
        ];

        foreach ($candidatos as [$lat, $lng]){
            if (! is_numeric($lat) || ! is_numeric($lng)) {
                continue;
            }

            $lat = (float) $lat;
            $lng = (float) $lng;

            if ($lat >= -90 && $lat <= 90 && $lng >= -180 && $lng <= 180) {
                return ['lat' => $lat, 'lng' => $lng];
            }
        }
        return null;
    }
}
