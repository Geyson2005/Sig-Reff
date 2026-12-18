<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class ComprobarUsuarioActivo
{
  //bloquea el acceso de usuarios desactivados por el gerente

    public function handle(Request $solicitud, Closure $siguiente): Response
    {
        if (Auth::check() && ! Auth::user()->esta_activo) {
            Auth::logout();
            $solicitud->session()->invalidate();
            $solicitud->session()->regenerateToken();

            return redirect()->route('login')
                ->withErrors(['email' => 'Tu cuenta ha sido desactivada. Contacta a Gerencia.']);
        }

        return $siguiente($solicitud);
    }
}