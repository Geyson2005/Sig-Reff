@extends('layouts.app')

@section('title', 'Nuevo cliente')


@section('content')

    <x-ui.tarjeta class="max-w-3xl">
        <form method="POST" action="{{ route('clientes.store') }}" class="space-y-5">
            @csrf

            @include('clientes._formulario')

            <div class="flex items-center justify-end gap-3 border-t border-line pt-5">
                <a href="{{ route('clientes.index') }}" class="btn btn-secondary">Cancelar</a>
                <button type="submit" class="btn btn-primary">Guardar cliente</button>
            </div>
        </form>
    </x-ui.tarjeta>

@endsection