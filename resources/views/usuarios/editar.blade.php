@extends('layouts.app')

@section('title', 'Editar usuario')
@section('subtitle', $usuario->nombre)

@section('content')

    <x-ui.tarjeta class="max-w-3xl">
        <form method="POST" action="{{ route('usuarios.update', $usuario) }}" class="space-y-5">
            @csrf
            @method('PUT')

            @include('usuarios._formulario')

            <div class="flex items-center justify-end gap-3 border-t border-line pt-5">
                <a href="{{ route('usuarios.index') }}" class="btn btn-secondary">Cancelar</a>
                <button type="submit" class="btn btn-primary">Guardar cambios</button>
            </div>
        </form>
    </x-ui.tarjeta>

@endsection