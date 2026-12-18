<?php

namespace App\Http\Controllers;

use App\Http\Requests\SolicitudUnidad;
use App\Models\Unidad;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ControladorUnidad extends Controller
{
    // aqui se listan las unidades por orden alfabético y se pueden filtrar por nombre

    public function index(Request $solicitud): View
    {
        $busqueda = trim((string) $solicitud->input('busqueda', ''));
        $patron = '%' . addcslashes($busqueda, '%_\\') . '%';

        $unidades = Unidad::query()
            ->withCount('productos')
            ->when($busqueda !== '', function ($consulta) use ($patron) {
                $consulta->where(function ($interna) use ($patron) {
                    $interna->where('nombre', 'like', $patron)
                        ->orWhere('abreviatura', 'like', $patron);
                });
            })
            ->orderBy('nombre')
            ->paginate(15)
            ->withQueryString();

        return view('unidades.indice', compact('unidades'));
    }

    public function create(): View
    {
        return view('unidades.crear');
    }

    public function store(SolicitudUnidad $solicitud): RedirectResponse
    {
        $unidad = Unidad::create($solicitud->validated());

        return redirect()
            ->route('unidades.index')
            ->with('success', "Unidad «{$unidad->nombre}» creada correctamente.");
    }

    public function edit(Unidad $unidad): View
    {
        return view('unidades.editar', compact('unidad'));
    }

    public function update(SolicitudUnidad $solicitud, Unidad $unidad): RedirectResponse
    {
        $unidad->update($solicitud->validated());

        return redirect()
            ->route('unidades.index')
            ->with('success', "Unidad «{$unidad->nombre}» actualizada correctamente.");
    }

    // se puede eliminar una unidad solo si no tiene productos asociados
    public function destroy(Unidad $unidad): RedirectResponse
    {
        if ($unidad->productos()->exists()) {
            return back()->with(
                'error',
                "No se puede eliminar «{$unidad->nombre}» porque tiene productos asociados."
            );
        }

        $nombre = $unidad->nombre;
        $unidad->delete();

        return redirect()
            ->route('unidades.index')
            ->with('success', "Unidad «{$nombre}» eliminada.");
    }
}