<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;

class ControladorPanelPrincipal extends Controller
{
  //redirige a cada usuario a la vista que corresponde a su rol

  public function index(): RedirectResponse
  {

        $usuario = Auth::user();

        return match ($usuario->rol) {
            'gerencia'  => redirect()->route('gerencia.liquidacion'),
            'encargado' => redirect()->route('encargado.panel'),
            'chofer'    => redirect()->route('chofer.ruta'),
            default     => abort(403, 'Rol no reconocido'),
        };
  }
}