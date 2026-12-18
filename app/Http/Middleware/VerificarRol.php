<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class VerificarRol
{
  // restringe el acceso a rutas segun el rol del usuario

  public function handle(Request $solicitud, Closure $siguiente, string ...$roles): Response
  {
    if (! Auth::check()) {
      return redirect()->route('login');
    }

    $usuario = Auth::user();
    if (! in_array($usuario->rol, $roles, true)) {
      abort(403, 'No tienes permiso para acceder a este modulo');
    }
    return $siguiente($solicitud);
  }
}