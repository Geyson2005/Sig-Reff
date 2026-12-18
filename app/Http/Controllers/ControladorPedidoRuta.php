<?php

namespace App\Http\Controllers;

use App\Models\Pedido;
use App\Models\Ruta as RutaEntrega;
use App\Services\ServicioRuta;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ControladorPedidoRuta extends Controller
{
    public function store(Request $solicitud, RutaEntrega $ruta, ServicioRuta $servicio): RedirectResponse
    {
        $datos = $solicitud->validate(
            ['pedido_id' => ['required', 'integer', 'exists:pedidos,id']],
            [
                'pedido_id.required' => 'Selecciona un pedido.',
                'pedido_id.exists' => 'El pedido seleccionado no existe.',
            ]
        );

        $pedido = Pedido::findOrFail($datos['pedido_id']);

        try {
            $servicio->asignar($ruta, $pedido);
        } catch (DomainException $excepcion) {
            return redirect()->route('rutas.show', $ruta)->with('error', $excepcion->getMessage());
        }

        $resumen = $servicio->resumen($ruta);

        return redirect()
            ->route('rutas.show', $ruta)
            ->with('success', sprintf(
                'Pedido %s asignado. El camión va al %s %% del peso y al %s %% del volumen.',
                $pedido->codigo,
                $resumen['peso']['porcentaje'],
                $resumen['volumen']['porcentaje']
            ));
    }

    public function destroy(RutaEntrega $ruta, Pedido $pedido, ServicioRuta $servicio): RedirectResponse
    {
        try {
            $servicio->desasignar($ruta, $pedido);
        } catch (DomainException $excepcion) {
            return redirect()->route('rutas.show', $ruta)->with('error', $excepcion->getMessage());
        }

        return redirect()
            ->route('rutas.show', $ruta)
            ->with('success', "Pedido {$pedido->codigo} quitado de la ruta. Volvió al mapa.");
    }
}