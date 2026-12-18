<?php

namespace App\Http\Controllers;

use App\Http\Requests\SolicitudReingreso;
use App\Models\DetallePedido;
use App\Services\ServicioDevolucion;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ControladorDevolucion extends Controller
{
    public function index(Request $solicitud, ServicioDevolucion $servicio): View
    {
        $estado = (string) $solicitud->input('estado', 'pendiente');
        $busqueda = trim((string) $solicitud->input('busqueda', ''));

        return view('liquidacion.index', [
            'filas' => $servicio->paginar($estado, $busqueda),
            'resumen' => $servicio->resumenPendiente(),
            'estado' => array_key_exists($estado, ServicioDevolucion::FILTROS) ? $estado : 'pendiente',
            'busqueda' => $busqueda,
            'filtros' => ServicioDevolucion::FILTROS,
        ]);
    }

    public function reingresar(SolicitudReingreso $solicitud, DetallePedido $detalle, ServicioDevolucion $servicio): RedirectResponse
    {
        $datos = $solicitud->validated();

        try {
            $confirmado = $servicio->confirmarReingreso($detalle->id, (int) $datos['recibidas'], $datos['nota'] ?? null, $solicitud->user());
        } catch (DomainException $excepcion) {
            return back()->with('error', $excepcion->getMessage());
        }

        $confirmado->loadMissing('producto');

        return back()->with('success', sprintf(
            'Reingreso confirmado: %d de %d unidad(es) de %s volvieron al stock.',
            $confirmado->cantidad_reingresada,
            $confirmado->cantidad_rechazada,
            $confirmado->producto->nombre ?? 'producto'
        ));
    }
}
