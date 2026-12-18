<?php

namespace App\Http\Controllers\Chofer;

use App\Exceptions\ExcepcionEntrega;
use App\Http\Controllers\Controller;
use App\Http\Requests\SolicitudGuardarEntrega;
use App\Services\ServicioEntrega;
use App\Services\ServicioRutaChofer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ControladorApiChofer extends Controller
{
    public function sesion(Request $solicitud): JsonResponse
    {
        return response()
            ->json([
                'csrf' => csrf_token(),
                'usuario' => ['id' => $solicitud->user()->id, 'nombre' => $solicitud->user()->nombre],
                'now' => now()->toIso8601String(),
            ])
            ->header('Cache-Control', 'no-store');
    }

    public function rutaDeHoy(Request $solicitud, ServicioRutaChofer $servicio): JsonResponse
    {
        return response()
            ->json($servicio->rutasDeHoy($solicitud->user()))
            ->header('Cache-Control', 'no-store');
    }

    public function guardarEntrega(SolicitudGuardarEntrega $solicitud, ServicioEntrega $servicio): JsonResponse
    {
        try {
            $resultado = $servicio->registrar($solicitud->user(), $solicitud->validated(), $solicitud->file('foto'));
        } catch (ExcepcionEntrega $excepcion) {
            return response()->json(['message' => $excepcion->getMessage()], $excepcion->estado);
        }

        return response()->json($resultado, $resultado['duplicado'] ? 200 : 201);
    }
}