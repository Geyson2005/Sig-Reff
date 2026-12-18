<?php

namespace App\Http\Controllers;

use App\Models\ComprobanteEntrega;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ControladorComprobanteEntrega extends Controller
{
    public function foto(ComprobanteEntrega $comprobante): StreamedResponse
    {
        $disco = Storage::disk('local');

        abort_unless($disco->exists($comprobante->ruta_foto), 404);

        $mime = (string) $disco->mimeType($comprobante->ruta_foto);

        return $disco->response(
            $comprobante->ruta_foto,
            null,
            [
                'Content-Type' => str_starts_with($mime, 'image/') ? $mime : 'application/octet-stream',
                'X-Content-Type-Options' => 'nosniff',
                'Cache-Control' => 'private, no-store',
            ],
            'inline'
        );
    }
}