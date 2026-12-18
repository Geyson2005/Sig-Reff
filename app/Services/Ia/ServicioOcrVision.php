<?php

namespace App\Services\Ia;

use App\Exceptions\ExcepcionProcesamientoIa;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

class ServicioOcrVision
{
    public const MAXIMO_PAGINAS_PDF = 5;

    public function leer(string $bytes, string $mime): array
    {
        $clave = (string) config('services.vision.key');

        if ($clave === '') {
            throw new ExcepcionProcesamientoIa('Falta configurar GOOGLE_VISION_API_KEY.');
        }

        $esPdf = $mime === 'application/pdf';
        $base = rtrim((string) config('services.vision.endpoint'), '/');
        $caracteristicas = [['type' => 'DOCUMENT_TEXT_DETECTION']];
        $contexto = ['languageHints' => ['es']];

        $solicitud = $esPdf
            ? [
                'inputConfig' => ['content' => base64_encode($bytes), 'mimeType' => 'application/pdf'],
                'features' => $caracteristicas,
                'imageContext' => $contexto,
                'pages' => range(1, self::MAXIMO_PAGINAS_PDF),
            ]
            : [
                'image' => ['content' => base64_encode($bytes)],
                'features' => $caracteristicas,
                'imageContext' => $contexto,
            ];

        $respuesta = $this->enviarSolicitud($base . ($esPdf ? '/files:annotate' : '/images:annotate'), ['requests' => [$solicitud]], $clave);
        $cuerpo = $respuesta->json('responses.0');
        $cuerpo = is_array($cuerpo) ? $cuerpo : [];

        if (isset($cuerpo['error'])) {
            throw new ExcepcionProcesamientoIa('Google Cloud Vision no pudo leer el archivo: ' . ($cuerpo['error']['message'] ?? 'sin detalle'));
        }

        if (! $esPdf) {
            return ['text' => trim((string) ($cuerpo['fullTextAnnotation']['text'] ?? '')), 'truncado' => false];
        }

        $paginas = [];

        foreach ((array) ($cuerpo['responses'] ?? []) as $pagina) {
            if (isset($pagina['error'])) {
                throw new ExcepcionProcesamientoIa('Google Cloud Vision no pudo leer una página del PDF: ' . ($pagina['error']['message'] ?? 'sin detalle'));
            }

            $paginaTexto = trim((string) ($pagina['fullTextAnnotation']['text'] ?? ''));

            if ($paginaTexto !== '') {
                $paginas[] = $paginaTexto;
            }
        }

        return [
            'text' => implode("\n\n", $paginas),
            'truncado' => (int) ($cuerpo['totalPages'] ?? 0) > self::MAXIMO_PAGINAS_PDF,
        ];
    }

    private function enviarSolicitud(string $url, array $contenido, string $clave): Response
    {
        try {
            $respuesta = Http::withHeaders(['X-Goog-Api-Key' => $clave])
                ->acceptJson()
                ->timeout((int) config('services.vision.timeout', 15))
                ->retry(1, 400, function ($excepcion) {
                    return $excepcion instanceof ConnectionException
                        || ($excepcion instanceof RequestException
                            && in_array($excepcion->response->status(), [429, 500, 502, 503], true));
                }, throw: false)
                ->post($url, $contenido);
        } catch (ConnectionException $excepcion) {
            throw new ExcepcionProcesamientoIa('No se pudo conectar con Google Cloud Vision.', 0, $excepcion);
        }

        if ($respuesta->failed()) {
            throw new ExcepcionProcesamientoIa(sprintf(
                'Google Cloud Vision respondió con error %d: %s',
                $respuesta->status(),
                $respuesta->json('error.message') ?? 'sin detalle'
            ));
        }

        return $respuesta;
    }
}