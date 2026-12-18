<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ trim($__env->yieldContent('title', 'SIG-REFF')) }}</title>
    @include('partials.estilos-marca')
    <link href="https://fonts.googleapis.com/css2?family=Raleway:wght@400;700&display=swap" rel="stylesheet">

</head>
<body class="min-h-screen font-body">

    <div class="min-h-screen lg:grid lg:grid-cols-[45%_55%]">

        {{-- Panel de marca --}}
        <div 
            class="hidden lg:flex relative overflow-hidden flex-col justify-between p-12 bg-cover bg-center"
            style="background-image: linear-gradient(rgba(5, 91, 51, 0.35), rgba(5, 91, 51, 0.45)), url('{{ asset('images/login/login.jpg') }}');"
        >

            {{-- Capa adicional para mejorar contraste --}}
            <div class="absolute inset-0 bg-black/10"></div>

            {{-- Logo --}}
            <div class="relative z-10 flex items-center gap-2.5">

                <div class="w-9 h-9 rounded-lg bg-lime/90 flex items-center justify-center shadow-sm">

                    <svg 
                        viewBox="0 0 24 24" 
                        class="w-5 h-5 text-forest-dark" 
                        fill="currentColor"
                    >
                        <path d="M3 13h2l1-5h12l1 5h2v2h-1.1a2.5 2.5 0 0 1-4.8 0H10.9a2.5 2.5 0 0 1-4.8 0H4v-2zm3.5 3.5a.5.5 0 1 0 0-1 .5.5 0 0 0 0 1zm11 0a.5.5 0 1 0 0-1 .5.5 0 0 0 0 1zM7.3 10h9.4l-.6-3H7.9l-.6 3z"/>
                    </svg>

                </div>
                    <span class="text-white text-2xl font-extrabold " style="font-family: 'Raleway', sans-serif;">
                        SIG-REFF
                    </span>
                </div>


            {{-- Espacio central --}}
            <div class="relative z-10">
            </div>


            {{-- Copyright --}}
            <p class="relative z-10 text-white/70 text-xs">
                © {{ date('Y') }} Reff Business S.A.C. 
            </p>

        </div>

        {{-- Panel de contenido --}}
        <div class="flex items-center justify-center p-6 sm:p-10">
            <div class="w-full max-w-sm">
                <div class="lg:hidden flex items-center gap-2 mb-8">
                    <div class="w-8 h-8 rounded-lg bg-forest flex items-center justify-center">
                        <span class="text-lime font-display font-bold text-sm">R</span>
                    </div>
                    <span class="font-display font-bold text-ink">SIG-REFF</span>
                </div>

                @yield('content')
            </div>
        </div>
    </div>

</body>
</html>