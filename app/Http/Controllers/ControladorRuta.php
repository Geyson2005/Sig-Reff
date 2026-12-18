<?php

namespace App\Http\Controllers;

use App\Http\Requests\SolicitudRuta;
use App\Models\Ruta as RutaEntrega;
use App\Models\Camion;
use App\Models\Usuario;
use App\Services\ServicioRuta;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ControladorRuta extends Controller
{
    public function index(Request $solicitud): View
    {
        $busqueda = trim((string) $solicitud->input('busqueda', ''));
        $estado = (string) $solicitud->input('estado', '');
        $fecha = (string) $solicitud->input('fecha', '');
        $patron = '%' . addcslashes($busqueda, '%_\\') . '%';

        $rutas = RutaEntrega::query()
            ->with(['camion', 'chofer'])
            ->withCount('pedidosRuta')
            ->when($busqueda !== '', function ($consulta) use ($patron) {
                $consulta->where(function ($interna) use ($patron) {
                    $interna->where('codigo', 'like', $patron)
                        ->orWhereHas('camion', fn ($camion) => $camion->where('placa', 'like', $patron));
                });
            })
            ->when(array_key_exists($estado, RutaEntrega::ETIQUETAS_ESTADO), fn ($consulta) => $consulta->where('estado', $estado))
            ->when(preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha) === 1, fn ($consulta) => $consulta->whereDate('fecha_ruta', $fecha))
            ->orderByDesc('fecha_ruta')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('rutas.indice', compact('rutas'));
    }

    public function create(): View
    {
        return view('rutas.crear', [
            'camiones' => Camion::query()->where('estado', '!=', 'mantenimiento')->orderBy('placa')->get(),
            'choferes' => Usuario::query()->choferes()->activo()->orderBy('nombre')->get(['id', 'nombre']),
        ]);
    }

    public function store(SolicitudRuta $solicitud, ServicioRuta $servicio): RedirectResponse
    {
        try {
            $ruta = $servicio->create($solicitud->validated());
        } catch (DomainException $excepcion) {
            return back()->withInput()->with('error', $excepcion->getMessage());
        }

        return redirect()
            ->route('rutas.show', $ruta)
            ->with('success', "Ruta {$ruta->codigo} creada. Ahora asigna los pedidos.");
    }

    public function show(RutaEntrega $ruta, ServicioRuta $servicio): View
    {
        $ruta->load(['camion', 'chofer']);

        $resumen = $servicio->resumen($ruta);

        return view('rutas.mostrar', [
            'ruta' => $ruta,
            'resumen' => $resumen,
            'asignados' => $servicio->pedidosAsignados($ruta),
            'disponible' => $ruta->estado === 'planificada' ? $servicio->pedidosDisponibles($resumen) : collect(),
        ]);
    }

    public function edit(RutaEntrega $ruta): View|RedirectResponse
    {
        if ($ruta->estado !== 'planificada') {
            return redirect()
                ->route('rutas.show', $ruta)
                ->with('error', "La ruta {$ruta->codigo} ya no admite cambios (estado actual: {$ruta->etiqueta_estado}).");
        }

        $ruta->load('camion');

        return view('rutas.editar', [
            'ruta' => $ruta,
            'choferes' => Usuario::query()
                ->choferes()
                ->where(function ($consulta) use ($ruta) {
                    $consulta->where('esta_activo', true);
                    if ($ruta->chofer_id !== null) {
                        $consulta->orWhere('id', $ruta->chofer_id);
                    }
                })
                ->orderBy('nombre')
                ->get(['id', 'nombre', 'esta_activo']),
        ]);
    }

    public function update(SolicitudRuta $solicitud, RutaEntrega $ruta, ServicioRuta $servicio): RedirectResponse
    {
        try {
            $servicio->update($ruta, $solicitud->validated());
        } catch (DomainException $excepcion) {
            return back()->withInput()->with('error', $excepcion->getMessage());
        }

        return redirect()
            ->route('rutas.show', $ruta)
            ->with('success', "Ruta {$ruta->codigo} actualizada.");
    }

    public function cancelar(RutaEntrega $ruta, ServicioRuta $servicio): RedirectResponse
    {
        try {
            $servicio->cancelar($ruta);
        } catch (DomainException $excepcion) {
            return redirect()->route('rutas.show', $ruta)->with('error', $excepcion->getMessage());
        }

        return redirect()
            ->route('rutas.show', $ruta)
            ->with('success', "Ruta {$ruta->codigo} cancelada. Sus pedidos volvieron al mapa para asignarse de nuevo.");
    }
}