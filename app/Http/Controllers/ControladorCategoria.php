<?php

namespace App\Http\Controllers;

use App\Http\Requests\SolicitudCategoria;
use App\Models\Categoria;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ControladorCategoria extends Controller
{

    // aqui se listan las categorias y se pueden filtrar por nombre y estado

    public function index(Request $solicitud): View
    {
        $busqueda = trim((string) $solicitud->input('busqueda', ''));
        $estado = $solicitud->input('estado');
        $patron = '%' . addcslashes($busqueda, '%_\\') . '%';

        $categorias = Categoria::query()
            ->withCount('productos')
            ->when($busqueda !== '', fn ($consulta) => $consulta->where('nombre', 'like', $patron))
            ->when($estado === 'active', fn ($consulta) => $consulta->where('esta_activo', true))
            ->when($estado === 'inactive', fn ($consulta) => $consulta->where('esta_activo', false))
            ->orderBy('nombre')
            ->paginate(15)
            ->withQueryString();

        return view('categorias.indice', compact('categorias'));
    }

    public function create(): View
    {
        return view('categorias.crear');
    }

    public function store(SolicitudCategoria $solicitud): RedirectResponse
    {
        $categoria = Categoria::create($solicitud->validated());

        return redirect()
            ->route('categorias.index')
            ->with('success', "Categoría «{$categoria->nombre}» creada correctamente.");
    }

    public function edit(Categoria $categoria): View
    {
        return view('categorias.editar', compact('categoria'));
    }

    public function update(SolicitudCategoria $solicitud, Categoria $categoria): RedirectResponse
    {
        $categoria->update($solicitud->validated());

        return redirect()
            ->route('categorias.index')
            ->with('success', "Categoría «{$categoria->nombre}» actualizada correctamente.");
    }

    
    // aqui se activa o se descativa la categoria, ya que no existe eliminación
    public function alternarEstado(Categoria $categoria): RedirectResponse
    {
        $categoria->update(['esta_activo' => ! $categoria->esta_activo]);

        $mensaje = $categoria->esta_activo
            ? "Categoría «{$categoria->nombre}» activada."
            : "Categoría «{$categoria->nombre}» desactivada.";

        return back()->with('success', $mensaje);
    }
}