<?php

namespace App\Http\Controllers;

use App\Http\Requests\SolicitudProducto;
use App\Models\Categoria;
use App\Models\Producto;
use App\Models\Unidad;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ControladorProducto extends Controller
{
    
    public function index(Request $solicitud): View
    {
        $busqueda = trim((string) $solicitud->input('busqueda', ''));
        $estado = $solicitud->input('estado');
        $patron = '%' . addcslashes($busqueda, '%_\\') . '%';

        $productos = Producto::query()
            ->with(['categoria', 'unidad'])
            ->when($busqueda !== '', function ($consulta) use ($patron) {
                $consulta->where(function ($interna) use ($patron) {
                    $interna->where('nombre', 'like', $patron)
                        ->orWhere('sku', 'like', $patron);
                });
            })
            ->when($solicitud->filled('categoria_id'), function ($consulta) use ($solicitud) {
                $consulta->where('categoria_id', (int) $solicitud->input('categoria_id'));
            })
            ->when($estado === 'active', fn ($consulta) => $consulta->where('esta_activo', true))
            ->when($estado === 'inactive', fn ($consulta) => $consulta->where('esta_activo', false))
            ->orderBy('nombre')
            ->paginate(15)
            ->withQueryString();

        return view('productos.indice', [
            'productos' => $productos,
            'categorias' => Categoria::orderBy('nombre')->get(['id', 'nombre']),
        ]);
    }

    public function create(): View
    {
        return view('productos.crear', $this->datosFormulario());
    }

    
    public function store(SolicitudProducto $solicitud): RedirectResponse
    {
        $producto = Producto::create(array_merge($solicitud->validated(), [
            'existencias_actuales' => 0,
            'existencias_comprometidas' => 0,
        ]));

        return redirect()
            ->route('productos.index')
            ->with('success', "Producto «{$producto->nombre}» creado con stock inicial 0.");
    }

    public function edit(Producto $producto): View
    {
        return view('productos.editar', array_merge($this->datosFormulario($producto), ['producto' => $producto]));
    }

    
    public function update(SolicitudProducto $solicitud, Producto $producto): RedirectResponse
    {
        $producto->update($solicitud->validated());

        return redirect()
            ->route('productos.index')
            ->with('success', "Producto «{$producto->nombre}» actualizado correctamente.");
    }

    
    public function alternarEstado(Producto $producto): RedirectResponse
    {
        $producto->update(['esta_activo' => ! $producto->esta_activo]);

        $mensaje = $producto->esta_activo
            ? "Producto «{$producto->nombre}» activado."
            : "Producto «{$producto->nombre}» desactivado.";

        return back()->with('success', $mensaje);
    }

    
    private function datosFormulario(?Producto $producto = null): array
    {
        $categorias = Categoria::query()
            ->where(function ($consulta) use ($producto) {
                $consulta->where('esta_activo', true);
                if ($producto !== null) {
                    $consulta->orWhere('id', $producto->categoria_id);
                }
            })
            ->orderBy('nombre')
            ->get();

        return [
            'categorias' => $categorias,
            'unidades' => Unidad::orderBy('nombre')->get(),
        ];
    }
}