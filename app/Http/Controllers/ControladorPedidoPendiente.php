<?php

namespace App\Http\Controllers;

use App\Http\Requests\SolicitudReprogramarPendientes;
use App\Models\PedidoPendiente;
use App\Services\ServicioPedidoPendiente;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ControladorPedidoPendiente extends Controller
{
    public function index(Request $solicitud, ServicioPedidoPendiente $servicio): View
    {
        $estado = (string) $solicitud->input('estado', 'pendiente');
        $busqueda = trim((string) $solicitud->input('busqueda', ''));

        return view('pedidos-pendientes.index', [
            'filas' => $servicio->paginar($estado, $busqueda),
            'resumen' => $servicio->resumenPendiente(),
            'estado' => array_key_exists($estado, ServicioPedidoPendiente::FILTROS) ? $estado : 'pendiente',
            'busqueda' => $busqueda,
            'filtros' => ServicioPedidoPendiente::FILTROS,
        ]);
    }

    public function reprogramar(SolicitudReprogramarPendientes $solicitud, ServicioPedidoPendiente $servicio): RedirectResponse
    {
        try {
            $resultado = $servicio->reprogramar($solicitud->validated()['saldos'], $solicitud->user());
        } catch (DomainException $excepcion) {
            return back()->with('error', $excepcion->getMessage());
        }

        $pedido = $resultado['pedido'];

        $mensaje = "Saldos reprogramados en el pedido {$pedido->codigo}. Revísalo y apruébalo para asignarlo a una ruta.";

        if ($resultado['advertencias'] !== []) {
            $mensaje .= ' '.implode(' ', $resultado['advertencias']);
        }

        return redirect()->route('pedidos.show', $pedido)->with('success', $mensaje);
    }

    public function cancelar(PedidoPendiente $saldo, ServicioPedidoPendiente $servicio, Request $solicitud): RedirectResponse
    {
        try {
            $cancelado = $servicio->cancelar($saldo->id, $solicitud->user());
        } catch (DomainException $excepcion) {
            return back()->with('error', $excepcion->getMessage());
        }

        return back()->with('success', sprintf(
            'Saldo cancelado: %d unidad(es) de «%s» ya no se entregarán.',
            $cancelado->cantidad_pendiente,
            $cancelado->producto->nombre ?? 'producto'
        ));
    }
}
