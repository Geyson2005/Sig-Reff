<?php

namespace App\Http\Controllers;

use App\Http\Requests\SolicitudImportacion;
use App\Models\Importacion;
use App\Models\Producto;
use App\Models\Proveedor;
use App\Services\ServicioImportacion;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ControladorImportacion extends Controller
{
    
    public function index(Request $solicitud): View
    {
        $busqueda = trim((string) $solicitud->input('busqueda', ''));
        $patron = '%' . addcslashes($busqueda, '%_\\') . '%';

        $importaciones = Importacion::query()
            ->with(['proveedor', 'usuario'])
            ->withCount('detalles')
            ->withSum('detalles', 'cantidad')
            ->when($busqueda !== '', function ($consulta) use ($patron) {
                $consulta->where(function ($interna) use ($patron) {
                    $interna->where('codigo', 'like', $patron)
                        ->orWhereHas('proveedor', fn ($proveedor) => $proveedor->where('razon_social', 'like', $patron));
                });
            })
            ->when($solicitud->filled('proveedor_id'), fn ($consulta) => $consulta->where('proveedor_id', (int) $solicitud->input('proveedor_id')))
            ->orderByDesc('fecha_importacion')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('importaciones.indice', [
            'importaciones' => $importaciones,
            'proveedores' => Proveedor::orderBy('razon_social')->get(['id', 'razon_social']),
        ]);
    }

    public function create(): View
    {
        return view('importaciones.crear', [
            'proveedores' => Proveedor::activo()->orderBy('razon_social')->get(['id', 'razon_social']),
            'productos' => Producto::activo()->with('unidad')->orderBy('nombre')->get(),
        ]);
    }

    public function store(SolicitudImportacion $solicitud, ServicioImportacion $servicio): RedirectResponse
    {
        try {
            $importacion = $servicio->registrar($solicitud->validated(), $solicitud->user());
        } catch (DomainException $excepcion) {
            return back()->withInput()->with('error', $excepcion->getMessage());
        }

        return redirect()
            ->route('importaciones.show', $importacion)
            ->with('success', "Importación {$importacion->codigo} registrada. El stock fue actualizado.");
    }

    public function show(Importacion $importacion): View
    {
        $importacion->load(['proveedor', 'usuario', 'detalles.producto.unidad']);

        return view('importaciones.mostrar', compact('importacion'));
    }
}