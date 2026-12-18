<?php

namespace App\Http\Controllers;

use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ControladorRecursosChofer extends Controller
{
    public function trabajadorServicio(): BinaryFileResponse
    {
        $ruta = public_path('chofer/trabajador-servicio.js');

        abort_unless(is_file($ruta), 404);

        return response()->file($ruta, [
            'Content-Type' => 'application/javascript; charset=utf-8',
            'Service-Worker-Allowed' => '/chofer/',
            'Cache-Control' => 'no-cache, max-age=0',
        ]);
    }

    public function manifiesto(): Response
    {
        $manifiesto = [
            'name' => 'SIG-REFF · Mi ruta',
            'short_name' => 'Mi ruta',
            'description' => 'Hoja de ruta y entregas del chofer de Reff Business',
            'lang' => 'es-PE',
            'start_url' => route('chofer.ruta', [], false),
            'scope' => '/chofer/',
            'display' => 'standalone',
            'orientation' => 'portrait',
            'background_color' => '#F6F7F2',
            'theme_color' => '#0B5D34',
            'icons' => [
                ['src' => request()->getBaseUrl().'/chofer/icono-192.png', 'sizes' => '192x192', 'type' => 'image/png', 'purpose' => 'any'],
                ['src' => request()->getBaseUrl().'/chofer/icono-512.png', 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'any'],
                ['src' => request()->getBaseUrl().'/chofer/icono-512-enmascarable.png', 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'maskable'],
            ],
        ];

        return response(json_encode($manifiesto, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), 200, [
            'Content-Type' => 'application/manifest+json; charset=utf-8',
            'Cache-Control' => 'no-cache',
        ]);
    }
}
