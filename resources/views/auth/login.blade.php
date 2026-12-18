@extends('layouts.invitado')

@section('title', 'Iniciar Sesión')

@section('content')
      <link href="https://fonts.googleapis.com/css2?family=Great+Vibes&display=swap" rel="stylesheet">

      <h2 class="text-5xl text-green-700 text-center" style="font-family: 'Great Vibes', cursive;">
          Bienvenido
      </h2>

    @if ($errors->any())
        <div class="mb-5 flex items-start gap-2.5 p-3.5 bg-amber-50 border border-amber-200 rounded-lg">
            <svg class="w-4.5 h-4.5 text-amber-600 shrink-0 mt-0.5" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M12 8v4M12 16h.01"/></svg>
            <div class="text-sm text-amber-700">
                @foreach ($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        </div>
    @endif

    <form method="POST" action="{{ route('login') }}" class="space-y-4">
        @csrf

        <div>
            <label for="email" class="block text-sm font-medium text-ink mb-1.5">Correo electrónico</label>
            <input
                id="email"
                type="email"
                name="email"
                value="{{ old('email') }}"
                required
                autofocus
                class="brand-input"
            >
        </div>

        <div>
            <div class="flex items-center justify-between mb-1.5">
                <label for="password" class="block text-sm font-medium text-ink">Contraseña</label>
            </div>
            <input
                id="password"
                type="password"
                name="password"
                required
                class="brand-input"
            >
        </div>

        <label class="flex items-center gap-2 pt-1">
            <input type="checkbox" name="remember" class="rounded border-gray-300 text-forest focus:ring-forest">
            <span class="text-sm text-slate-600">Recordarme</span>
        </label>

        <button type="submit" class="btn btn-primary w-full mt-2">
            Ingresar
        </button>
    </form>


@endsection