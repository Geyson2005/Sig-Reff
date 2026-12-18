<?php

namespace App\Http\Controllers;

use App\Http\Requests\SolicitudProveedor;
use App\Models\Proveedor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ControladorProveedor extends Controller
{
    
    //Lista de proveedores con búsqueda por razón social o RUC
    
    public function index(Request $solicitud): View
    {
        $busqueda = trim((string) $solicitud->input('busqueda', ''));
        $estado = $solicitud->input('estado');
        $patron = '%' . addcslashes($busqueda, '%_\\') . '%';

        $proveedores = Proveedor::query()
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

        return view('proveedores.indice', compact('proveedores'));
    }

    public function create(): View
    {
        return view('proveedores.crear');
    }

    public function store(SolicitudProveedor $solicitud): RedirectResponse
    {
        $proveedor = Proveedor::create($solicitud->validated());

        return redirect()
            ->route('proveedores.index')
            ->with('success', "Proveedor «{$proveedor->razon_social}» registrado correctamente.");
    }

    public function edit(Proveedor $proveedor): View
    {
        return view('proveedores.editar', compact('proveedor'));
    }

    // editar los datos de contacto no afecta los movimientos historicos ya que estos se vinculan por el ID

    public function update(SolicitudProveedor $solicitud, Proveedor $proveedor): RedirectResponse
    {
        $proveedor->update($solicitud->validated());

        return redirect()
            ->route('proveedores.index')
            ->with('success', "Proveedor «{$proveedor->razon_social}» actualizado correctamente.");
    }


    public function alternarEstado(Proveedor $proveedor): RedirectResponse
    {
        $proveedor->update(['esta_activo' => ! $proveedor->esta_activo]);

        $mensaje = $proveedor->esta_activo
            ? "Proveedor «{$proveedor->razon_social}» activado."
            : "Proveedor «{$proveedor->razon_social}» desactivado.";

        return back()->with('success', $mensaje);
    }
}