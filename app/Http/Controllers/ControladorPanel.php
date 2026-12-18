<?php

namespace App\Http\Controllers;

use App\Models\RegistroAuditoria;
use App\Models\Cliente;
use App\Models\Pedido;
use App\Models\Producto;
use Illuminate\View\View;
use App\Services\ServicioDevolucion;

class ControladorPanel extends Controller
{
    public function gerencia(ServicioDevolucion $devoluciones): View
    {
        return view('paneles.gerencia', [
            'devoluciones' => $devoluciones->resumenPendiente(),
            'productosActivos' => Producto::activo()->count(),
            'productosConExistenciasBajas' => Producto::activo()->existenciasBajas()->count(),
            'pedidosPendientes' => Pedido::pendienteRevision()->count(),
            'entregasParciales' => Pedido::entregadoParcialmente()->count(),
            'registrosRecientes' => RegistroAuditoria::with(['usuario', 'producto'])
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->limit(6)
                ->get(),
        ]);
    }

    public function encargado(ServicioDevolucion $devoluciones): View
    {
        return view('paneles.encargado', [
            'devoluciones' => $devoluciones->resumenPendiente(),
            'clientesActivos' => Cliente::activo()->count(),
            'productosActivos' => Producto::activo()->count(),
            'productosConExistenciasBajas' => Producto::activo()->existenciasBajas()->count(),
            'pedidosPendientes' => Pedido::pendienteRevision()->count(),
            'listaExistenciasBajas' => Producto::activo()
                ->existenciasBajas()
                ->with('unidad')
                ->orderBy('existencias_actuales')
                ->limit(5)
                ->get(),
        ]);
    }

    public function chofer(): View
    {
        return view('chofer.app');
    }
}