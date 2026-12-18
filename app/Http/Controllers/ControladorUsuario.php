<?php

namespace App\Http\Controllers;

use App\Http\Requests\SolicitudUsuario;
use App\Models\Usuario;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ControladorUsuario extends Controller
{
    
    private const ROLES_GESTIONABLES = ['encargado', 'chofer'];

    
    public function index(Request $solicitud): View
    {
        $busqueda = trim((string) $solicitud->input('busqueda', ''));
        $rol = $solicitud->input('rol');
        $estado = $solicitud->input('estado');
        $patron = '%' . addcslashes($busqueda, '%_\\') . '%';

        $usuarios = Usuario::query()
            ->whereIn('rol', self::ROLES_GESTIONABLES)
            ->when($busqueda !== '', function ($consulta) use ($patron) {
                $consulta->where(function ($interna) use ($patron) {
                    $interna->where('nombre', 'like', $patron)
                        ->orWhere('email', 'like', $patron);
                });
            })
            ->when(in_array($rol, self::ROLES_GESTIONABLES, true), fn ($consulta) => $consulta->where('rol', $rol))
            ->when($estado === 'active', fn ($consulta) => $consulta->where('esta_activo', true))
            ->when($estado === 'inactive', fn ($consulta) => $consulta->where('esta_activo', false))
            ->orderBy('nombre')
            ->paginate(15)
            ->withQueryString();

        return view('usuarios.indice', compact('usuarios'));
    }

    public function create(): View
    {
        return view('usuarios.crear');
    }

    
    public function store(SolicitudUsuario $solicitud): RedirectResponse
    {
        $usuario = Usuario::create(array_merge($solicitud->validated(), ['esta_activo' => true]));

        return redirect()
            ->route('usuarios.index')
            ->with('success', "Usuario «{$usuario->nombre}» creado con el rol {$usuario->rol}.");
    }

    public function edit(Usuario $usuario): View
    {
        $this->comprobarGestionPermitida($usuario);

        return view('usuarios.editar', compact('usuario'));
    }

    public function update(SolicitudUsuario $solicitud, Usuario $usuario): RedirectResponse
    {
        $this->comprobarGestionPermitida($usuario);

        $datos = $solicitud->validated();

        // Contraseña en blanco: se conserva la actual.
        if (empty($datos['password'])) {
            unset($datos['password']);
        }

        $usuario->update($datos);

        return redirect()
            ->route('usuarios.index')
            ->with('success', "Usuario «{$usuario->nombre}» actualizado correctamente.");
    }

    
    public function alternarEstado(Usuario $usuario): RedirectResponse
    {
        $this->comprobarGestionPermitida($usuario);

        $usuario->update(['esta_activo' => ! $usuario->esta_activo]);

        $mensaje = $usuario->esta_activo
            ? "Usuario «{$usuario->nombre}» activado."
            : "Usuario «{$usuario->nombre}» desactivado. Su sesión se cerrará en su próximo intento de acceso.";

        return back()->with('success', $mensaje);
    }

    
    private function comprobarGestionPermitida(Usuario $usuario): void
    {
        abort_unless(
            in_array($usuario->rol, self::ROLES_GESTIONABLES, true),
            403,
            'Las cuentas de Gerencia no se administran desde este módulo.'
        );
    }
}