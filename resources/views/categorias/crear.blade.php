@extends('layouts.app')

@section('title', 'Nueva categoría')


@section('content')

    <x-ui.tarjeta class="max-w-2xl">
        <form method="POST" action="{{ route('categorias.store') }}" class="space-y-5">
            @csrf

            @include('categorias._formulario')

            <div class="flex items-center justify-end gap-3 border-t border-line pt-5">
                <a href="{{ route('categorias.index') }}" class="btn btn-secondary">Cancelar</a>
                <button type="submit" class="btn btn-primary">Guardar categoría</button>
            </div>
        </form>
    </x-ui.tarjeta>

@endsection