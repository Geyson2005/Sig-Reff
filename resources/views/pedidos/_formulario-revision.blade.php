@php
    $detalles = old('detalles', $pedido->detalles->map(fn ($linea) => [
        'producto_id' => $linea->producto_id,
        'cantidad' => $linea->cantidad_solicitada,
    ])->values()->all());

    if (empty($detalles)) {
        $detalles = [['producto_id' => '', 'cantidad' => '']];
    }

    $siguiente = max(array_map('intval', array_keys($detalles))) + 1;
@endphp

<form method="POST" action="{{ route('pedidos.update', $pedido) }}" class="space-y-6">
    @csrf
    @method('PUT')

    <x-ui.tarjeta titulo="Pedido interpretado">
        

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

    <div class="flex flex-wrap items-center justify-end gap-3">
        <button type="submit" name="accion" value="save" class="btn btn-secondary">Guardar cambios</button>
        <button type="submit" name="accion" value="approve" class="btn btn-primary"
                onclick="return confirm('¿Aprobar el pedido? Las unidades quedarán reservadas como stock comprometido.')">
            Guardar y aprobar
        </button>
    </div>
</form>

<details class="card-panel mt-6 p-5" @if ($errors->has('motivo')) open @endif>
    <summary class="cursor-pointer font-display font-bold text-danger">Rechazar este pedido</summary>

    <form method="POST" action="{{ route('pedidos.rechazar', $pedido) }}" class="mt-4 space-y-4">
        @csrf

        <x-ui.campo etiqueta="Motivo del rechazo" nombre="motivo" :obligatorio="true"
                    ayuda="Quedará registrado junto con tu nombre y la fecha.">
            <textarea id="motivo" name="motivo" rows="3" required maxlength="500"
                    @class(['brand-input', 'is-invalid' => $errors->has('motivo')])>{{ old('motivo') }}</textarea>
        </x-ui.campo>

        <button type="submit" class="btn btn-danger-ghost border border-danger/30"
                onclick="return confirm('¿Rechazar el pedido completo? Esta acción no se puede deshacer.')">
            Rechazar pedido
        </button>
    </form>
</details>

<template id="item-row-template">@include('pedidos._fila-detalle', ['indice' => '__INDEX__', 'detalle' => []])</template>

@push('scripts')
    @include('partials.filas-detalles-dinamicas')
@endpush
