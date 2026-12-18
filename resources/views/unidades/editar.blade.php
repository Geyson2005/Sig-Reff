@extends('layouts.app')

@section('title', 'Editar unidad de medida')
@section('subtitle', $unidad->nombre)

@section('content')

    <x-ui.tarjeta class="max-w-2xl">
        <form method="POST" action="{{ route('unidades.update', $unidad) }}" class="space-y-5">
            @csrf
            @method('PUT')

            @include('unidades._formulario')

            <div class="flex items-center justify-end gap-3 border-t border-line pt-5">
                <a href="{{ route('unidades.index') }}" class="btn btn-secondary">Cancelar</a>
                <button type="submit" class="btn btn-primary">Guardar cambios</button>
            </div>
        </form>
    </x-ui.tarjeta>

@endsection