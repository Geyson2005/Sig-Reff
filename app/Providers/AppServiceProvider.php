<?php

namespace App\Providers;

use App\Jobs\ProcesarMensajeWhatsApp;
use App\Models\Producto;
use App\Observers\ObservadorProducto;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        if (! class_exists('App\\Jobs\\ProcessWhatsAppMessage', false)) {
            class_alias(ProcesarMensajeWhatsApp::class, 'App\\Jobs\\ProcessWhatsAppMessage');
        }
    }

    public function boot(): void
    {
        // RF.02 - Registro automático de auditoría en cambios de stock
        Producto::observe(ObservadorProducto::class);
    }
}
