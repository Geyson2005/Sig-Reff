@extends('layouts.chofer')

@section('content')

    <div id="app"
            data-route-url="{{ route('chofer.api.ruta', [], false) }}"
            data-session-url="{{ route('chofer.api.sesion', [], false) }}"
            data-deliveries-url="{{ route('chofer.api.entregas.store', [], false) }}"
            data-login-url="{{ route('login', [], false) }}"
            data-sw-url="{{ route('chofer.sw', [], false) }}"
            data-sw-scope="/chofer/"
            data-user-id="{{ auth()->id() }}"
            data-user="{{ auth()->user()->nombre }}">
        <p class="boot">Cargando tu ruta…</p>
    </div>

    <form id="logout-form" method="POST" action="{{ route('logout', [], false) }}" hidden>
        @csrf
    </form>

    <noscript>
        <p class="boot">Esta aplicación necesita JavaScript para funcionar.</p>
    </noscript>

@endsection

@push('scripts')
    @php
        $versionRecurso = fn (string $archivo) => is_file(public_path("chofer/{$archivo}")) ? filemtime(public_path("chofer/{$archivo}")) : 0;
    @endphp
    <script src="{{ request()->getBaseUrl() }}/chofer/almacenamiento-local.js?v={{ $versionRecurso('almacenamiento-local.js') }}" defer></script>
    <script src="{{ request()->getBaseUrl() }}/chofer/sincronizacion.js?v={{ $versionRecurso('sincronizacion.js') }}" defer></script>
    <script src="{{ request()->getBaseUrl() }}/chofer/chofer.js?v={{ $versionRecurso('chofer.js') }}" defer></script>
@endpush
