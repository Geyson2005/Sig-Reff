<?php

use App\Http\Middleware\ComprobarUsuarioActivo;
use App\Http\Middleware\RedirigirSiAutenticado;
use App\Http\Middleware\VerificarRol;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->alias([
            'rol' => VerificarRol::class,
            'activo' => ComprobarUsuarioActivo::class,
            'guest' => RedirigirSiAutenticado::class,
        ]);

        // El webhook de WhatsApp lo llama Meta: no trae sesión ni token CSRF.
        // Se protege con la firma X-Hub-Signature-256 (ver ControladorWebhookWhatsApp).
        $middleware->validateCsrfTokens(except: ['webhooks/*']);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();