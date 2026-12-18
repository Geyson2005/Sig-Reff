<header class="flex items-center justify-between gap-4 border-b border-line bg-white px-5 py-4 sm:px-6 lg:px-8">
    <div class="flex items-center gap-3">
        <button type="button" id="sidebar-toggle"
                class="flex h-9 w-9 items-center justify-center rounded-lg border border-line text-ink lg:hidden"
                aria-label="Abrir menú de navegación">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
        </button>
        <div>
            <h1 class="font-display text-lg font-bold leading-tight text-ink">{{ $titulo ?: 'Panel' }}</h1>
            @if (!empty($subtitulo))
                <p class="mt-0.5 text-xs text-muted">{{ $subtitulo }}</p>
            @endif
        </div>
    </div>

    <div class="flex items-center gap-3">
        <div class="hidden flex-col items-end leading-tight sm:flex">
            <span class="text-sm font-medium text-ink">{{ auth()->user()->nombre }}</span>
            <span class="text-[11px] capitalize text-muted">{{ auth()->user()->rol }}</span>
        </div>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="btn btn-secondary">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="M16 17l5-5-5-5"/><path d="M21 12H9"/></svg>
                <span class="hidden sm:inline">Salir</span>
            </button>
        </form>
    </div>
</header>