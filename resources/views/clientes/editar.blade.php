@extends('layouts.app')

@section('title', 'Editar cliente')
@section('subtitle', $cliente->razon_social)

@section('content')

    <x-ui.tarjeta class="max-w-3xl">
        <form method="POST" action="{{ route('clientes.update', $cliente) }}" class="space-y-5">
            @csrf
            @method('PUT')

            @include('clientes._formulario')

            <div class="flex items-center justify-end gap-3 border-t border-line pt-5">
                <a href="{{ route('clientes.index') }}" class="btn btn-secondary">Cancelar</a>
                <button type="submit" class="btn btn-primary">Guardar cambios</button>
            </div>
        </form>
    </x-ui.tarjeta>

@endsection