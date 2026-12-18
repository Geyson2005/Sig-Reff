@extends('layouts.app')

@section('title', 'Panel de Gerencia')

@section('content')
    <x-ui.alerta-devoluciones :resumen="$devoluciones" />

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-ui.tarjeta-estadistica etiqueta="Productos activos" :valor="$productosActivos"  />
        <x-ui.tarjeta-estadistica etiqueta="Bajo stock mínimo" :valor="$productosConExistenciasBajas"  tono="amber" />
        <x-ui.tarjeta-estadistica etiqueta="Pedidos por revisar" :valor="$pedidosPendientes"  />
        <x-ui.tarjeta-estadistica etiqueta="Rechazos parciales" :valor="$entregasParciales"  tono="amber" />
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-3">
        <x-ui.tarjeta titulo="Actividad reciente" :relleno="false" class="lg:col-span-2">
            @include('partials.actividad-reciente', ['registros' => $registrosRecientes])
        </x-ui.tarjeta>

        <!--
        <x-ui.tarjeta titulo="Liquidación Ámbar">
            <p class="text-sm leading-relaxed text-muted">
                Las entregas con rechazo parcial se resaltarán aquí en color ámbar para exigir el reingreso físico al almacén.
            </p>
            <div class="mt-4 rounded-lg border border-amber-200 bg-amber-50 px-3 py-2.5 text-xs font-medium text-amber-700">
                Este módulo se habilita en el Sprint 7.
            </div>
        </x-ui.tarjeta>
    </div>
    -->

@endsection