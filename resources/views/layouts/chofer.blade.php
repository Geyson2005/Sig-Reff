<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#0B5D34">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-title" content="Mi ruta">
    <title>Mi ruta</title>
    <link rel="manifest" href="{{ route('chofer.manifiesto', [], false) }}">
    <link rel="icon" type="image/png" sizes="192x192" href="{{ request()->getBaseUrl() }}/chofer/icono-192.png">
    <link rel="apple-touch-icon" href="{{ request()->getBaseUrl() }}/chofer/icono-192.png">
    <link rel="stylesheet" href="{{ request()->getBaseUrl() }}/chofer/chofer.css?v={{ is_file(public_path('chofer/chofer.css')) ? filemtime(public_path('chofer/chofer.css')) : 0 }}">
    <script>
        // Si un archivo no carga o la aplicación falla al iniciar, se muestra el motivo en pantalla.
        window.addEventListener('error', function (evento) {
            var inicio = document.querySelector('#app .boot');

            if (!inicio) { return; }

            var objetivo = evento.target;

            inicio.textContent = objetivo && objetivo.tagName === 'SCRIPT'
                ? 'No se pudo cargar ' + objetivo.src
                : 'Error al iniciar la aplicación: ' + (evento.message || 'desconocido');
        }, true);
    </script>
</head>
<body>
    @yield('content')
    @stack('scripts')
</body>
</html>
