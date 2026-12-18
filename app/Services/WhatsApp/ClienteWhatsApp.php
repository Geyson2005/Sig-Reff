<?php

namespace App\Services\WhatsApp;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class ClienteWhatsApp
{
    public function enviarTexto(string $destinatario, string $cuerpo): void
    {
        if (! (bool) config('services.whatsapp.send_replies', true)) {
            return;
        }

        $token = (string) config('services.whatsapp.token');
        $telefonoId = (string) config('services.whatsapp.phone_number_id');

        if ($token === '' || $telefonoId === '') {
            Log::warning('WhatsApp: faltan WHATSAPP_TOKEN o WHATSAPP_PHONE_NUMBER_ID; no se envió la respuesta.');

            return;
        }

        try {
            $respuesta = Http::withToken($token)
                ->acceptJson()
                ->timeout(10)
                ->post($this->direccionApi($telefonoId . '/messages'), [
                    'messaging_product' => 'whatsapp',
                    'to' => $destinatario,
                    'type' => 'text',
                    'text' => ['preview_url' => false, 'body' => Str::limit($cuerpo, 3800, '…')],
                ]);

            if ($respuesta->failed()) {
                Log::warning('WhatsApp: no se pudo enviar la respuesta', [
                    'status' => $respuesta->status(),
                    'error' => $respuesta->json('error.message'),
                ]);
            }
        } catch (Throwable $excepcion) {
            Log::warning('WhatsApp: error al enviar la respuesta', ['error' => $excepcion->getMessage()]);
        }
    }

    public function descargarArchivo(string $archivoMultimediaId): array
    {
        $token = (string) config('services.whatsapp.token');

        if ($token === '') {
            throw new RuntimeException('Falta configurar WHATSAPP_TOKEN.');
        }

        $maximoBytes = (int) config('services.whatsapp.max_media_bytes', 15 * 1024 * 1024);

        $metadatos = Http::withToken($token)->acceptJson()->timeout(15)->get($this->direccionApi($archivoMultimediaId));
        $url = (string) $metadatos->json('url', '');

        if ($metadatos->failed() || ! str_starts_with($url, 'https://')) {
            throw new RuntimeException('No se pudo obtener los datos del archivo desde WhatsApp.');
        }

        if ((int) $metadatos->json('file_size', 0) > $maximoBytes) {
            throw new RuntimeException('El archivo recibido supera el tamaño permitido.');
        }

        $archivo = Http::withToken($token)->timeout(30)->get($url);

        if ($archivo->failed()) {
            throw new RuntimeException('No se pudo descargar el archivo desde WhatsApp.');
        }

        if (strlen($archivo->body()) > $maximoBytes) {
            throw new RuntimeException('El archivo recibido supera el tamaño permitido.');
        }

        return ['bytes' => $archivo->body(), 'mime' => (string) $metadatos->json('mime_type', '')];
    }

    private function direccionApi(string $rutaArchivo): string
    {
        return sprintf(
            'https://graph.facebook.com/%s/%s',
            (string) config('services.whatsapp.graph_version', 'v23.0'),
            ltrim($rutaArchivo, '/')
        );
    }
}