@extends('layouts.app')

@section('title', 'Nueva importación')

@section('content')

    @php
        $detalles = old('detalles', [['producto_id' => '', 'cantidad' => '']]);
        $siguiente = max(array_map('intval', array_keys($detalles))) + 1;
    @endphp

    <form method="POST" action="{{ route('importaciones.store') }}" class="max-w-4xl space-y-6">
        @csrf

        <x-ui.tarjeta titulo="Datos de la importación">
            <div class="grid gap-5 sm:grid-cols-2">
                <x-ui.campo etiqueta="Proveedor" nombre="proveedor_id" :obligatorio="true">
                    <select id="proveedor_id" name="proveedor_id" required
                            @class(['brand-input', 'is-invalid' => $errors->has('proveedor_id')])>
                        <option value="">Selecciona un proveedor</option>
                        @foreach ($proveedores as $proveedor)
                            <option value="{{ $proveedor->id }}" @selected((string) old('proveedor_id') === (string) $proveedor->id)>
                                {{ $proveedor->razon_social }}
                            </option>
                        @endforeach
                    </select>
                </x-ui.campo>

                <x-ui.campo etiqueta="Fecha de ingreso" nombre="fecha_importacion" :obligatorio="true">
                    <input id="fecha_importacion" name="fecha_importacion" type="date" required max="{{ today()->toDateString() }}"
                            value="{{ old('fecha_importacion', today()->toDateString()) }}"
                            @class(['brand-input', 'is-invalid' => $errors->has('fecha_importacion')])>
                </x-ui.campo>

                <x-ui.campo etiqueta="Notas" nombre="notas"  class="sm:col-span-2">
                    <textarea id="notas" name="notas" rows="2" maxlength="1000"
                            @class(['brand-input', 'is-invalid' => $errors->has('notas')])>{{ old('notas') }}</textarea>
                </x-ui.campo>
            </div>
        </x-ui.tarjeta>

        <x-ui.tarjeta titulo="Productos ingresados">
            @error('detalles')
                <p class="mb-3 text-sm text-danger">{{ $message }}</p>
            @enderror

            <div id="import-rows" data-next="{{ $siguiente }}" class="space-y-3">
                @foreach ($detalles as $indice => $detalle)
                    @include('importaciones._fila-detalle', ['indice' => $indice])
                @endforeach
            </div>

            <div class="mt-4 flex items-center justify-between gap-3">
                <button type="button" id="add-row" class="btn btn-secondary">+ Agregar producto</button>
                <p class="text-sm text-muted">
                    Total de unidades:
                    <span id="total-units" class="font-display font-bold text-ink">0</span>
                </p>
            </div>
        </x-ui.tarjeta>

        <div class="flex items-center justify-end gap-3">
            <a href="{{ route('importaciones.index') }}" class="btn btn-secondary">Cancelar</a>
            <button type="submit" class="btn btn-primary">Registrar importación</button>
        </div>
    </form>

    <template id="import-row-template">@include('importaciones._fila-detalle', ['indice' => '__INDEX__', 'detalle' => []])</template>

    @push('scripts')
        <script>
            (function () {
                var filas = document.getElementById('import-rows');
                var plantilla = document.getElementById('import-row-template');
                var botonAgregar = document.getElementById('add-row');
                var elementoTotal = document.getElementById('total-units');
                var siguiente = parseInt(filas.dataset.next, 10);

                function actualizar() {
                    var total = 0;
                    filas.querySelectorAll('input[type="number"]').forEach(function (entrada) {
                        var valor = parseInt(entrada.value, 10);
                        if (!isNaN(valor) && valor > 0) { total += valor; }
                    });
                    elementoTotal.textContent = total.toLocaleString('es-PE');

                    var unicaFila = filas.querySelectorAll('[data-row]').length === 1;
                    filas.querySelectorAll('[data-remove]').forEach(function (boton) { boton.disabled = unicaFila; });
                }

                botonAgregar.addEventListener('click', function () {
                    var contenedor = document.createElement('div');
                    contenedor.innerHTML = plantilla.innerHTML.split('__INDEX__').join(siguiente++).trim();
                    filas.appendChild(contenedor.firstElementChild);
                    actualizar();
                });

                filas.addEventListener('click', function (evento) {
                    var boton = evento.target.closest('[data-remove]');
                    if (!boton || filas.querySelectorAll('[data-row]').length === 1) { return; }
                    boton.closest('[data-row]').remove();
                    actualizar();
                });

                filas.addEventListener('input', actualizar);
                actualizar();
            })();
        </script>
    @endpush

@endsection
