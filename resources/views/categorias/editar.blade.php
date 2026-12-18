@extends('layouts.app')

@section('title', 'Editar categoría')
@section('subtitle', $categoria->nombre)

@section('content')

    <x-ui.tarjeta class="max-w-2xl">
        <form method="POST" action="{{ route('categorias.update', $categoria) }}" class="space-y-5">
            @csrf
            @method('PUT')

            @include('categorias._formulario')

            <div class="flex items-center justify-end gap-3 border-t border-line pt-5">
                <a href="{{ route('categorias.index') }}" class="btn btn-secondary">Cancelar</a>
                <button type="submit" class="btn btn-primary">Guardar cambios</button>
            </div>
        </form>
    </x-ui.tarjeta>

@endsection