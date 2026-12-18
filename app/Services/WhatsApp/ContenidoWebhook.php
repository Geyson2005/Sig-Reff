<?php

namespace App\Services\WhatsApp;

class ContenidoWebhook
{
    
    public static function mensajes(array $contenido): array
    {
        $resultado = [];

        foreach ((array) ($contenido['entry'] ?? []) as $entrada) {
            if (! is_array($entrada)) {
                continue;
            }

            foreach ((array) ($entrada['changes'] ?? []) as $cambio) {
                if (! is_array($cambio)) {
                    continue;
                }

                $valor = is_array($cambio['value'] ?? null) ? $cambio['value'] : [];

                foreach ((array) ($valor['messages'] ?? []) as $mensaje) {
                    if (! is_array($mensaje)) {
                        continue;
                    }

                    $id = (string) ($mensaje['id'] ?? '');
                    $remitente = preg_replace('/\D+/', '', (string) ($mensaje['from'] ?? '')) ?? '';
                    $tipo = (string) ($mensaje['type'] ?? '');

                    if ($id === '' || $remitente === '') {
                        continue;
                    }

                    $texto = null;

                    if ($tipo === 'text') {
                        $cuerpo = is_array($mensaje['text'] ?? null) ? $mensaje['text'] : [];
                        $texto = (string) ($cuerpo['body'] ?? '');
                    }

                    $archivoMultimedia = in_array($tipo, ['image', 'document'], true) && is_array($mensaje[$tipo] ?? null)
                        ? $mensaje[$tipo]
                        : [];

                    $resultado[] = [
                        'id' => $id,
                        'from' => $remitente,
                        'type' => $tipo,
                        'text' => $texto,
                        'media_id' => isset($archivoMultimedia['id']) ? (string) $archivoMultimedia['id'] : null,
                        'caption' => isset($archivoMultimedia['caption']) ? (string) $archivoMultimedia['caption'] : null,
                    ];
                }
            }
        }

        return $resultado;
    }

    public static function tieneFirmaValida(string $cuerpoOriginal, string $cabecera, string $secreto): bool
    {
        if ($secreto === '' || $cabecera === '') {
            return false;
        }

        return hash_equals('sha256=' . hash_hmac('sha256', $cuerpoOriginal, $secreto), $cabecera);
    }
}