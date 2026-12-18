@extends('layouts.app')

@section('title', 'Nuevo camión')

@section('content')

    <x-ui.tarjeta class="max-w-3xl">
        <form method="POST" action="{{ route('camiones.store') }}" class="space-y-5">
            @csrf

            @include('camiones._formulario')

            <div class="flex items-center justify-end gap-3 border-t border-line pt-5">
                <a href="{{ route('camiones.index') }}" class="btn btn-secondary">Cancelar</a>
                <button type="submit" class="btn btn-primary">Guardar camión</button>
            </div>
        </form>
    </x-ui.tarjeta>

@endsection