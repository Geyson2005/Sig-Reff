<?php

namespace App\Jobs;

use App\Models\Pedido;
use App\Services\ServicioCapturaPedido;
use App\Services\WhatsApp\ClienteWhatsApp;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Throwable;

class ProcesarMensajeWhatsApp implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels {
        __unserialize as private restaurarPropiedades;
    }

    public int $tries = 3;

    public int $timeout = 120;

    public array $backoff = [10, 60];

    public function __construct(public array $mensaje)
    {
    }

    public function __unserialize(array $valores): void
    {
        if (array_key_exists('message', $valores) && ! array_key_exists('mensaje', $valores)) {
            $valores['mensaje'] = $valores['message'];
        }

        $this->restaurarPropiedades($valores);
    }

    public function handle(ClienteWhatsApp $whatsapp, ServicioCapturaPedido $captura): void
    {
        $id = (string) ($this->mensaje['id'] ?? '');
        $remitente = (string) ($this->mensaje['from'] ?? '');

        if ($id === '' || $remitente === '') {
            return;
        }

        // Meta reenvía el aviso si tarda en recibir respuesta: un mensaje se procesa una sola vez.
        if (Pedido::where('mensaje_origen_id', $id)->exists()) {
            return;
        }

        $cliente = $captura->buscarClientePorTelefono($remitente);

        if ($cliente === null) {
            // Se avisa una sola vez por hora, para no gastar mensajes ni responder a quien insista.
            if (Cache::add('wa-unknown-sender:' . $remitente, 1, now()->addHour())) {
                $whatsapp->enviarTexto($remitente, 'Tu número no está registrado como cliente de Reff Business. Comunícate con el almacén para registrarlo.');
            }

            return;
        }

        $tipo = (string) ($this->mensaje['type'] ?? '');

        if ($tipo === 'text') {
            $texto = trim((string) ($this->mensaje['text'] ?? ''));

            // Sin ningún número no puede ser un pedido: se evita gastar IA y crear pedidos vacíos con un "hola".
            if (! preg_match('/\d/u', $texto)) {
                $whatsapp->enviarTexto($remitente, 'Para hacer un pedido envía la lista de productos con sus cantidades, o una foto o un PDF de tu pedido.');

                return;
            }

            $pedido = $captura->desdeTexto($cliente, $texto, $id);
        } elseif ($tipo === 'image' || $tipo === 'document') {
            $archivoMultimediaId = (string) ($this->mensaje['media_id'] ?? '');

            if ($archivoMultimediaId === '') {
                return;
            }

            $archivoMultimedia = $whatsapp->descargarArchivo($archivoMultimediaId);
            $mime = ServicioCapturaPedido::detectarMime($archivoMultimedia['bytes']);

            if ($mime === null) {
                $whatsapp->enviarTexto($remitente, 'No pudimos leer ese archivo. Envía una imagen (JPG, PNG o WEBP) o un PDF.');

                return;
            }

            $pedido = $captura->desdeArchivo($cliente, $archivoMultimedia['bytes'], $mime, $id, $this->mensaje['caption'] ?? null);
        } else {
            $whatsapp->enviarTexto($remitente, 'Por ahora solo podemos leer pedidos en texto, imagen o PDF.');

            return;
        }

        $whatsapp->enviarTexto($remitente, $this->confirmacion($pedido));
    }

    public function failed(Throwable $excepcion): void
    {
        Log::error('WhatsApp: no se pudo procesar el mensaje', [
            'mensaje_id' => $this->mensaje['id'] ?? null,
            'error' => $excepcion->getMessage(),
        ]);

        $remitente = (string) ($this->mensaje['from'] ?? '');

        if ($remitente !== '') {
            app(ClienteWhatsApp::class)->enviarTexto($remitente, 'No pudimos procesar tu mensaje. Inténtalo de nuevo en unos minutos o comunícate con el almacén.');
        }
    }

    private function confirmacion(Pedido $pedido): string
    {
        $lineas = $pedido->detalles()->count();

        $texto = "✅ Recibimos tu pedido {$pedido->codigo}.";

        if ($lineas > 0) {
            $texto .= " Identificamos {$lineas} producto(s).";
        }

        return $texto . ($pedido->requiere_revision_manual
            ? ' Un encargado revisará contigo los detalles.'
            : ' Un encargado lo revisará y aprobará pronto.');
    }
}
