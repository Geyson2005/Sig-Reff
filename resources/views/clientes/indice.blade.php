@extends('layouts.app')

@section('title', 'Clientes')

@section('content')

    <x-ui.barra-listado
        texto-ayuda="Buscar por razón social o RUC..."
        restablecer-ruta="clientes.index"
        crear-ruta="clientes.create"
        crear-etiqueta="Nuevo cliente" />

    <x-ui.tarjeta :relleno="false">
        <div class="overflow-x-auto">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Razón social</th>
                        <th>RUC</th>
                        <th>Contacto</th>
                        <th>Ubicación</th>
                        <th>Estado</th>
                        <th class="!text-right">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($clientes as $cliente)
                        <tr>
                            <td>
                                <p class="font-medium text-ink">{{ $cliente->razon_social }}</p>
                                @if ($cliente->direccion)
                                    <p class="text-xs text-muted">{{ $cliente->direccion }}</p>
                                @endif
                            </td>
                            <td class="text-muted">{{ $cliente->ruc ?? '—' }}</td>
                            <td class="text-muted">
                                <p>{{ $cliente->telefono ?? '—' }}</p>
                                @if ($cliente->numero_whatsapp)
                                    <p class="text-xs">WhatsApp: {{ $cliente->numero_whatsapp }}</p>
                                @endif
                            </td>
                            <td>
                                @if ($cliente->latitud !== null && $cliente->longitud !== null)
                                    <span class="rounded-md bg-forest-50 px-2 py-1 text-xs font-medium text-forest">Geolocalizado</span>
                                @else
                                    <span class="rounded-md bg-amber-50 px-2 py-1 text-xs font-medium text-amber-700">Sin coordenadas</span>
                                @endif
                            </td>
                            <td><x-ui.insignia-estado :activo="$cliente->esta_activo" /></td>
                            <td>
                                <div class="flex items-center justify-end gap-2">
                                    <a href="{{ route('clientes.edit', $cliente) }}" class="btn btn-secondary !px-3 !py-1.5 !text-xs">Editar</a>
                                    <x-ui.alternar-estado :accion="route('clientes.alternar', $cliente)" :activo="$cliente->esta_activo" />
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-10 text-center text-muted">No se encontraron clientes.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-ui.tarjeta>

    <div class="mt-4">{{ $clientes->links() }}</div>

@endsection