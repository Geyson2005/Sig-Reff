<?php

namespace App\Http\Middleware;

use App\Providers\RouteServiceProvider;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class RedirigirSiAutenticado
{
  //evita que un usuario ya autenticado vea nuevamente el formulario de login

  public function handle(Request $solicitud, Closure $siguiente, ...$autenticadores): Response
  {
    $autenticadores = empty($autenticadores) ? [null] : $autenticadores;

    foreach ($autenticadores as $autenticador) {
      if (Auth::guard($autenticador)->check()) {
        return redirect()->route('dashboard');
      }
  }
    return $siguiente($solicitud);
  }
}