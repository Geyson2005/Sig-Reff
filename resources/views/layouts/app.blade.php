<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ trim($__env->yieldContent('title', 'Panel')) }}</title>
    @include('partials.estilos-marca')
    @stack('estilos')
</head>
<body class="min-h-screen bg-cream font-body">

    @php
        $tituloPagina = trim($__env->yieldContent('title', 'Panel'));
        $subtituloPagina = trim($__env->yieldContent('subtitle', ''));
    @endphp

    <div id="sidebar-overlay" class="fixed inset-0 z-30 hidden bg-ink/50 lg:hidden"></div>

    <div class="min-h-screen lg:grid lg:grid-cols-[248px_1fr]">

        @include('partials.barra-lateral')

        <div class="flex min-h-screen min-w-0 flex-col">
            @include('partials.barra-superior', ['titulo' => $tituloPagina, 'subtitulo' => $subtituloPagina])

            <main class="flex-1 p-5 sm:p-6 lg:p-8">
                @include('partials.mensajes-sesion')
                @yield('content')
            </main>
        </div>
    </div>

    <script>
        (function () {
            var barraLateral = document.getElementById('sidebar');
            var superposicion = document.getElementById('sidebar-overlay');
            var alternador = document.getElementById('sidebar-toggle');
            if (!barraLateral || !superposicion || !alternador) { return; }

            function establecerAbierto(abierto) {
                barraLateral.classList.toggle('-translate-x-full', !abierto);
                superposicion.classList.toggle('hidden', !abierto);
            }

            alternador.addEventListener('click', function () {
                establecerAbierto(barraLateral.classList.contains('-translate-x-full'));
            });
            superposicion.addEventListener('click', function () { establecerAbierto(false); });
        })();
    </script>
    @stack('scripts')
</body>
</html>