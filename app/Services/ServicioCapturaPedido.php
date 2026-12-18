<?php

namespace App\Services;

use App\Exceptions\ExcepcionProcesamientoIa;
use App\Models\Cliente;
use App\Models\Pedido;
use App\Services\Ia\InterpreteTextoPedido;
use App\Services\Ia\ServicioOcrVision;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ServicioCapturaPedido
{
    private const EXTENSIONES_MIME = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'application/pdf' => 'pdf',
    ];

    public function __construct(
        private readonly ServicioOcrVision $ocr,
        private readonly InterpreteTextoPedido $interprete
    ) {
    }

    public function buscarClientePorTelefono(string $digitos): ?Cliente
    {
        if ($digitos === '') {
            return null;
        }

        return Cliente::query()
            ->activo()
            ->whereNotNull('numero_whatsapp')
            ->whereRaw(
                "REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(numero_whatsapp, '+', ''), ' ', ''), '-', ''), '(', ''), ')', '') = ?",
                [$digitos]
            )
            ->first();
    }

    public static function detectarMime(string $bytes): ?string
    {
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->buffer($bytes);

        return is_string($mime) && isset(self::EXTENSIONES_MIME[$mime]) ? $mime : null;
    }

    public function desdeTexto(Cliente $cliente, string $texto, ?string $mensajeId = null): Pedido
    {
        $resultado = ['coincidencias' => [], 'sin_coincidencia' => [], 'truncado' => false];
        $fallo = false;

        $inicio = hrtime(true);

        try {
            $resultado = $this->interprete->interpretar($texto);
        } catch (ExcepcionProcesamientoIa $excepcion) {
            $fallo = true;
            Log::warning('Captura de pedido: falló la interpretación del texto', ['error' => $excepcion->getMessage()]);
        }

        $milisegundos = $this->milisegundosTranscurridos($inicio);

        Log::info('Captura de pedido por texto', ['nlp_ms' => $milisegundos, 'lineas' => count($resultado['coincidencias'])]);

        $notas = [];

        if ($fallo) {
            $notas[] = 'La lectura automática no estuvo disponible: revisa el mensaje original.';
        }

        if ($resultado['truncado']) {
            $notas[] = 'El mensaje era muy largo: solo se interpretó el inicio.';
        }

        return $this->persistir($cliente, 'whatsapp_nlp', $mensajeId, [
            'texto_original_ocr' => Str::limit($texto, 20000, ''),
            'duracion_ocr_ms' => $milisegundos,
        ], $resultado, $fallo || $resultado['truncado'], $notas);
    }

    public function desdeArchivo(Cliente $cliente, string $bytes, string $mime, ?string $mensajeId = null, ?string $pieArchivo = null): Pedido
    {
        $rutaArchivo = $this->guardarArchivo($bytes, $mime);

        $texto = '';
        $fallo = false;
        $truncado = false;
        $ocrMs = null;
        $notas = [];

        if (strlen($bytes) > (int) config('services.vision.max_bytes', 7 * 1024 * 1024)) {
            $fallo = true;
            $notas[] = 'El archivo es demasiado grande para la lectura automática: revisa el original.';
        } else {
            $inicio = hrtime(true);

            try {
                $lectura = $this->ocr->leer($bytes, $mime);
                $texto = $lectura['text'];
                $truncado = $lectura['truncado'];
            } catch (ExcepcionProcesamientoIa $excepcion) {
                $fallo = true;
                Log::warning('Captura de pedido: falló el OCR', ['error' => $excepcion->getMessage()]);
            }

            $ocrMs = $this->milisegundosTranscurridos($inicio);
        }

        $resultado = ['coincidencias' => [], 'sin_coincidencia' => [], 'truncado' => false];
        $nlpMs = null;

        if ($texto !== '') {
            $inicio = hrtime(true);

            try {
                $resultado = $this->interprete->interpretar($texto);
            } catch (ExcepcionProcesamientoIa $excepcion) {
                $fallo = true;
                Log::warning('Captura de pedido: falló la interpretación del texto leído', ['error' => $excepcion->getMessage()]);
            }

            $nlpMs = $this->milisegundosTranscurridos($inicio);
        }

        Log::info('Captura de pedido por archivo', [
            'mime' => $mime,
            'ocr_ms' => $ocrMs,
            'nlp_ms' => $nlpMs,
            'lineas' => count($resultado['coincidencias']),
        ]);

        if ($fallo && ! isset($notas[0])) {
            $notas[] = 'La lectura automática no estuvo disponible: revisa el documento original.';
        }

        if ($truncado) {
            $notas[] = 'El PDF tiene más de ' . ServicioOcrVision::MAXIMO_PAGINAS_PDF . ' páginas: solo se leyeron las primeras.';
        }

        if ($resultado['truncado']) {
            $notas[] = 'El texto leído era muy largo: solo se interpretó el inicio.';
        }

        if (! $fallo && $texto === '') {
            $notas[] = 'No se encontró texto legible en el archivo.';
        }

        return $this->persistir($cliente, 'whatsapp_ocr', $mensajeId, [
            'ruta_archivo_original' => $rutaArchivo,
            'mime_archivo_original' => $mime,
            'texto_original_ocr' => $texto !== '' ? Str::limit($texto, 20000, '') : null,
            'duracion_ocr_ms' => $ocrMs,
        ], $resultado, $fallo || $truncado || $resultado['truncado'], $notas, $pieArchivo);
    }

    private function persistir(
        Cliente $cliente,
        string $origen,
        ?string $mensajeId,
        array $atributos,
        array $resultado,
        bool $forzarRevision,
        array $notas,
        ?string $pieArchivo = null
    ): Pedido {
        $requiereRevision = $forzarRevision || $resultado['coincidencias'] === [] || $resultado['sin_coincidencia'] !== [];

        if ($pieArchivo !== null && trim($pieArchivo) !== '') {
            $notas[] = 'Mensaje del cliente: ' . Str::limit(trim($pieArchivo), 500, '…');
        }

        try {
            return DB::transaction(function () use ($cliente, $origen, $mensajeId, $atributos, $resultado, $requiereRevision, $notas) {
                $pedido = Pedido::create(array_merge($atributos, [
                    'cliente_id' => $cliente->id,
                    'origen' => $origen,
                    'mensaje_origen_id' => $mensajeId,
                    'estado' => 'pendiente_revision',
                    'notas' => $notas !== [] ? implode("\n", $notas) : null,
                    'requiere_revision_manual' => $requiereRevision,
                    'lineas_sin_coincidencia' => $resultado['sin_coincidencia'] !== [] ? $resultado['sin_coincidencia'] : null,
                ]));

                foreach ($resultado['coincidencias'] as $linea) {
                    $pedido->detalles()->create([
                        'producto_id' => $linea['producto_id'],
                        'cantidad_solicitada' => $linea['cantidad'],
                        'texto_original' => $linea['texto_original'] !== '' ? $linea['texto_original'] : null,
                    ]);
                }

                ServicioRegistroAuditoria::registrar(
                    accion: 'pedido_capturado',
                    tipoModelo: 'Pedido',
                    modeloId: $pedido->id,
                    campoModificado: 'origen',
                    valorNuevo: Str::limit(sprintf(
                        '%s: %s, cliente %s, %d producto(s)%s',
                        $pedido->codigo,
                        $origen,
                        $cliente->razon_social,
                        count($resultado['coincidencias']),
                        $requiereRevision ? ', requiere revisión' : ''
                    ), 250, '…')
                );

                return $pedido;
            });
        } catch (UniqueConstraintViolationException $excepcion) {
            $existente = $mensajeId !== null ? Pedido::where('mensaje_origen_id', $mensajeId)->first() : null;

            if ($existente !== null) {
                return $existente;
            }

            throw $excepcion;
        }
    }

    private function guardarArchivo(string $bytes, string $mime): string
    {
        $rutaArchivo = 'pedidos/' . now()->format('Y/m') . '/' . Str::uuid() . '.' . self::EXTENSIONES_MIME[$mime];

        Storage::disk('local')->put($rutaArchivo, $bytes);

        return $rutaArchivo;
    }

    private function milisegundosTranscurridos(int|float $inicio): int
    {
        return (int) round((hrtime(true) - $inicio) / 1_000_000);
    }
}