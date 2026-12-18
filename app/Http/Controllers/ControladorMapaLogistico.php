<?php

namespace App\Http\Controllers;

use App\Services\ServicioMapaLogistico;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

class ControladorMapaLogistico extends Controller
{
  public function index(): View
  {
    return view('logistica.mapa', ['datosUrl' => route('logistica.mapa.datos')]);
  }

  public function datos(ServicioMapaLogistico $servicio): JsonResponse
    {
        return response()->json($servicio->obtenerPanorama())->header('Cache-Control', 'no-store');
    }
}