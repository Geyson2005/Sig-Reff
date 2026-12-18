<?php

namespace App\Http\Controllers;

use App\Http\Requests\SolicitudCliente;
use App\Models\Cliente;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ControladorCliente extends Controller
{
    //Lista de clientes con búsqueda por razón social o RUC
    
    public function index(Request $solicitud): View
    {
        $busqueda = trim((string) $solicitud->input('busqueda', ''));
        $estado = $solicitud->input('estado');
        $patron = '%' . addcslashes($busqueda, '%_\\') . '%';

        $clientes = Cliente::query()
            ->when($busqueda !== '', function ($consulta) use ($patron) {
                $consulta->where(function ($interna) use ($patron) {
                    $interna->where('razon_social', 'like', $patron)
                        ->orWhere('ruc', 'like', $patron);
                });
            })
            ->when($estado === 'active', fn ($consulta) => $consulta->where('esta_activo', true))
            ->when($estado === 'inactive', fn ($consulta) => $consulta->where('esta_activo', false))
            ->orderBy('razon_social')
            ->paginate(15)
            ->withQueryString();

        return view('clientes.indice', compact('clientes'));
    }

    public function create(): View
    {
        return view('clientes.crear');
    }

    public function store(SolicitudCliente $solicitud): RedirectResponse
    {
        $cliente = Cliente::create($solicitud->validated());

        return redirect()
            ->route('clientes.index')
            ->with('success', "Cliente «{$cliente->razon_social}» registrado correctamente.");
    }

    public function edit(Cliente $cliente): View
    {
        return view('clientes.editar', compact('cliente'));
    }

    // editar un cliente no afecta los movimientos historicos ya que estos se vinculan por el ID

    public function update(SolicitudCliente $solicitud, Cliente $cliente): RedirectResponse
    {
        $cliente->update($solicitud->validated());

        return redirect()
            ->route('clientes.index')
            ->with('success', "Cliente «{$cliente->razon_social}» actualizado correctamente.");
    }

    
    public function alternarEstado(Cliente $cliente): RedirectResponse
    {
        $cliente->update(['esta_activo' => ! $cliente->esta_activo]);

        $mensaje = $cliente->esta_activo
            ? "Cliente «{$cliente->razon_social}» activado."
            : "Cliente «{$cliente->razon_social}» desactivado.";

        return back()->with('success', $mensaje);
    }
}