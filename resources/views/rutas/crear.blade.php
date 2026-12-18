@extends('layouts.app')

@section('title', 'Nueva ruta')


@section('content')

    <x-ui.tarjeta class="max-w-3xl">
        <form method="POST" action="{{ route('rutas.store') }}" class="space-y-5">
            @csrf

            @include('rutas._formulario')

            <div class="flex items-center justify-end gap-3 border-t border-line pt-5">
                <a href="{{ route('rutas.index') }}" class="btn btn-secondary">Cancelar</a>
                <button type="submit" class="btn btn-primary">Crear ruta</button>
            </div>
        </form>
    </x-ui.tarjeta>

@endsection

@push('scripts')
    <script>
        (function () {
            var camion = document.getElementById('truck_id');
            var chofer = document.getElementById('driver_id');

            if (!camion || !chofer) { return; }

            camion.addEventListener('change', function () {
                var opcion = camion.options[camion.selectedIndex];
                var suggested = opcion ? opcion.getAttribute('data-driver') : '';

                if (suggested && !chofer.value) { chofer.value = suggested; }
            });
        })();
    </script>
@endpush