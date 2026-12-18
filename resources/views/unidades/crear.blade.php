@extends('layouts.app')

@section('title', 'Nueva unidad de medida')

@section('content')

    <x-ui.tarjeta class="max-w-2xl">
        <form method="POST" action="{{ route('unidades.store') }}" class="space-y-5">
            @csrf

            @include('unidades._formulario')

            <div class="flex items-center justify-end gap-3 border-t border-line pt-5">
                <a href="{{ route('unidades.index') }}" class="btn btn-secondary">Cancelar</a>
                <button type="submit" class="btn btn-primary">Guardar unidad</button>
            </div>
        </form>
    </x-ui.tarjeta>

@endsection