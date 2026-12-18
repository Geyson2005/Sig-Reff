@extends('layouts.app')

@section('title', 'Usuarios')

@section('content')

    <x-ui.barra-listado
        texto-ayuda="Buscar por nombre o correo..."
        restablecer-ruta="usuarios.index"
        crear-ruta="usuarios.create"
        crear-etiqueta="Nuevo usuario">
        <x-slot:filtros>
            <select name="rol" aria-label="Rol" class="brand-input sm:!w-44">
                <option value="">Todos los roles</option>
                <option value="encargado" @selected(request('rol') === 'encargado')>Encargado</option>
                <option value="chofer" @selected(request('rol') === 'chofer')>Chofer</option>
            </select>
        </x-slot:filtros>
    </x-ui.barra-listado>

    <x-ui.tarjeta :relleno="false">
        <div class="overflow-x-auto">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Usuario</th>
                        <th>Rol</th>
                        <th>Teléfono</th>
                        <th>Estado</th>
                        <th class="!text-right">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($usuarios as $usuario)
                        <tr>
                            <td>
                                <p class="font-medium text-ink">{{ $usuario->nombre }}</p>
                                <p class="text-xs text-muted">{{ $usuario->email }}</p>
                            </td>
                            <td>
                                <span @class([
                                    'inline-flex rounded-full px-2.5 py-1 text-xs font-medium capitalize',
                                    'bg-forest-50 text-forest' => $usuario->rol === 'encargado',
                                    'bg-lime-soft/40 text-forest-dark' => $usuario->rol === 'chofer',
                                ])>{{ $usuario->rol }}</span>
                            </td>
                            <td class="text-muted">{{ $usuario->telefono ?? '—' }}</td>
                            <td><x-ui.insignia-estado :activo="$usuario->esta_activo" /></td>
                            <td>
                                <div class="flex items-center justify-end gap-2">
                                    <a href="{{ route('usuarios.edit', $usuario) }}" class="btn btn-secondary !px-3 !py-1.5 !text-xs">Editar</a>
                                    <x-ui.alternar-estado :accion="route('usuarios.alternar', $usuario)" :activo="$usuario->esta_activo" />
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-10 text-center text-muted">No se encontraron usuarios.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-ui.tarjeta>

    <div class="mt-4">{{ $usuarios->links() }}</div>

@endsection