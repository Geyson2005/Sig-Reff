<?php

namespace App\Http\Controllers;

use App\Http\Requests\SolicitudCamion;
use App\Models\Camion;
use App\Models\Usuario;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ControladorCamion extends Controller
{
    private const ESTADOS = ['disponible', 'en_ruta', 'mantenimiento'];

    
    public function index(Request $solicitud): View
    {
        $busqueda = trim((string) $solicitud->input('busqueda', ''));
        $estado = $solicitud->input('estado');
        $patron = '%' . addcslashes($busqueda, '%_\\') . '%';

        $camiones = Camion::query()
            ->with('choferPredeterminado')
            ->withCount('rutas')
            ->when($busqueda !== '', function ($consulta) use ($patron) {
                $consulta->where(function ($interna) use ($patron) {
                    $interna->where('placa', 'like', $patron)
                        ->orWhere('marca', 'like', $patron);
                });
            })
            ->when(in_array($estado, self::ESTADOS, true), fn ($consulta) => $consulta->where('estado', $estado))
            ->orderBy('placa')
            ->paginate(15)
            ->withQueryString();

        return view('camiones.indice', compact('camiones'));
    }

    public function create(): View
    {
        return view('camiones.crear', ['choferes' => $this->choferes()]);
    }

    public function store(SolicitudCamion $solicitud): RedirectResponse
    {
        $camion = Camion::create($solicitud->validated());

        return redirect()
            ->route('camiones.index')
            ->with('success', "Camión {$camion->placa} registrado correctamente.");
    }

    public function edit(Camion $camion): View
    {
        return view('camiones.editar', [
            'camion' => $camion,
            'choferes' => $this->choferes($camion),
        ]);
    }

    public function update(SolicitudCamion $solicitud, Camion $camion): RedirectResponse
    {
        $datos = $solicitud->validated();

        
        if ($camion->estado === 'en_ruta') {
            unset($datos['estado']);
        }

        $camion->update($datos);

        return redirect()
            ->route('camiones.index')
            ->with('success', "Camión {$camion->placa} actualizado correctamente.");
    }

    
    public function destroy(Camion $camion): RedirectResponse
    {
        $tieneRutasActivas = $camion->rutas()
            ->whereIn('estado', ['planificada', 'en_curso'])
            ->exists();

        if ($tieneRutasActivas) {
            return back()->with(
                'error',
                "No se puede eliminar el camión {$camion->placa}: tiene rutas activas. "
                . 'Si no debe usarse, cámbialo al estado «Mantenimiento».'
            );
        }

        if ($camion->rutas()->exists()) {
            return back()->with(
                'error',
                "No se puede eliminar el camión {$camion->placa}: tiene historial de rutas. "
                . 'Puedes cambiarlo al estado «Mantenimiento».'
            );
        }

        $placa = $camion->placa;
        $camion->delete();

        return redirect()
            ->route('camiones.index')
            ->with('success', "Camión {$placa} eliminado.");
    }

    
    private function choferes(?Camion $camion = null)
    {
        return Usuario::query()
            ->where('rol', 'chofer')
            ->where(function ($consulta) use ($camion) {
                $consulta->where('esta_activo', true);
                if ($camion?->chofer_predeterminado_id) {
                    $consulta->orWhere('id', $camion->chofer_predeterminado_id);
                }
            })
            ->orderBy('nombre')
            ->get(['id', 'nombre', 'esta_activo']);
    }
}