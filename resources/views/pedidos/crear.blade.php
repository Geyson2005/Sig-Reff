@extends('layouts.app')

@section('title', 'Nuevo pedido manual')

@section('content')

    @php
        $detalles = old('detalles', [['producto_id' => '', 'cantidad' => '']]);
        $siguiente = max(array_map('intval', array_keys($detalles))) + 1;
    @endphp

    <form method="POST" action="{{ route('pedidos.store') }}" class="max-w-4xl space-y-6">
        @csrf

        <x-ui.tarjeta titulo="Datos del pedido">
            <div class="grid gap-5 sm:grid-cols-2">
                <x-ui.campo etiqueta="Cliente" nombre="cliente_id" :obligatorio="true">
                    <select id="cliente_id" name="cliente_id" required
                            @class(['brand-input', 'is-invalid' => $errors->has('cliente_id')])>
                        <option value="">Selecciona un cliente</option>
                        @foreach ($clientes as $cliente)
                            <option value="{{ $cliente->id }}" @selected((string) old('cliente_id') === (string) $cliente->id)>
                                {{ $cliente->razon_social }}{{ $cliente->ruc ? ' · ' . $cliente->ruc : '' }}
                            </option>
                        @endforeach
                    </select>
                </x-ui.campo>

                <x-ui.campo etiqueta="Notas" nombre="notas">
                    <textarea id="notas" name="notas" rows="2" maxlength="1000"
                              @class(['brand-input', 'is-invalid' => $errors->has('notas')])>{{ old('notas') }}</textarea>
                </x-ui.campo>
            </div>
        </x-ui.tarjeta>

        <x-ui.tarjeta titulo="Productos solicitados">
            @error('detalles')
                <p class="mb-3 text-sm text-danger">{{ $message }}</p>
            @enderror

            <div id="item-rows" data-next="{{ $siguiente }}" class="space-y-3">
                @foreach ($detalles as $indice => $detalle)
                    @include('pedidos._fila-detalle', ['indice' => $indice])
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
            <a href="{{ route('pedidos.index') }}" class="btn btn-secondary">Cancelar</a>
            <button type="submit" class="btn btn-primary">Registrar pedido</button>
        </div>
    </form>

    <template id="item-row-template">@include('pedidos._fila-detalle', ['indice' => '__INDEX__', 'detalle' => []])</template>

    @push('scripts')
        @include('partials.filas-detalles-dinamicas')
    @endpush

@endsection
