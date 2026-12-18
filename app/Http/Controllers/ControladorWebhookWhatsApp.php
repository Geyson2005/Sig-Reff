<?php

namespace App\Http\Controllers;

use App\Jobs\ProcesarMensajeWhatsApp;
use App\Services\WhatsApp\ContenidoWebhook;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;

class ControladorWebhookWhatsApp extends Controller
{
    public function verificar(Request $solicitud): Response
    {
        $esperado = (string) config('services.whatsapp.verify_token');
        $recibido = (string) $solicitud->query('hub_verify_token', '');

        if ($esperado !== ''
            && $solicitud->query('hub_mode') === 'subscribe'
            && hash_equals($esperado, $recibido)) {
            return response((string) $solicitud->query('hub_challenge', ''), 200)
                ->header('Content-Type', 'text/plain');
        }

        abort(403);
    }

    public function recibir(Request $solicitud): Response
    {
        $valido = ContenidoWebhook::tieneFirmaValida(
            $solicitud->getContent(),
            (string) $solicitud->header('X-Hub-Signature-256', ''),
            (string) config('services.whatsapp.app_secret')
        );

        if (! $valido) {
            Log::warning('WhatsApp: firma del webhook inválida o WHATSAPP_APP_SECRET sin configurar.');

            abort(403);
        }

        $contenido = json_decode($solicitud->getContent(), true);

        foreach (ContenidoWebhook::mensajes(is_array($contenido) ? $contenido : []) as $mensaje) {
            ProcesarMensajeWhatsApp::dispatch($mensaje);
        }

        return response('EVENT_RECEIVED', 200);
    }
}