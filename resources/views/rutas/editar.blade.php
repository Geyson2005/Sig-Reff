@extends('layouts.app')

@section('title', 'Editar ruta')
@section('subtitle', $ruta->codigo)

@section('content')

    <x-ui.tarjeta class="max-w-3xl">
        <form method="POST" action="{{ route('rutas.update', $ruta) }}" class="space-y-5">
            @csrf
            @method('PUT')

            @include('rutas._formulario')

            <div class="flex items-center justify-end gap-3 border-t border-line pt-5">
                <a href="{{ route('rutas.show', $ruta) }}" class="btn btn-secondary">Cancelar</a>
                <button type="submit" class="btn btn-primary">Guardar cambios</button>
            </div>
        </form>
    </x-ui.tarjeta>

@endsection