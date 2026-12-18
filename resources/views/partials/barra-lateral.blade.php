@php
    $rol = auth()->user()->rol;

    $iconos = [
        'devolucion' => '<path d="M9 14 4 9l5-5"/><path d="M4 9h10.5a5.5 5.5 0 0 1 0 11H11"/>',
        'saldos' => '<path d="m12 3 9 5-9 5-9-5 9-5z"/><path d="m3 13 9 5 9-5"/>',
        'home' => '<path d="M3 10.5 12 3l9 7.5"/><path d="M5 9.5V21h14V9.5"/>',
        'usuarios' => '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20c0-3.5 3-5.5 6.5-5.5s6.5 2 6.5 5.5"/><path d="M16 4.5a3.5 3.5 0 0 1 0 7"/><path d="M18 14.8c2.2.6 3.5 2.4 3.5 5.2"/>',
        'building' => '<rect x="4" y="3" width="16" height="18" rx="1.5"/><path d="M9 8h2M13 8h2M9 12h2M13 12h2M10 21v-4h4v4"/>',
        'box' => '<path d="M21 8l-9-5-9 5 9 5 9-5z"/><path d="M3 8v8l9 5 9-5V8"/><path d="M12 13v8"/>',
        'tag' => '<path d="M20.6 13.4l-7.2 7.2a2 2 0 0 1-2.8 0L3 13V3h10l7.6 7.6a2 2 0 0 1 0 2.8z"/><circle cx="7.5" cy="7.5" r="1.3"/>',
        'ruler' => '<path d="M3 17L17 3l4 4L7 21z"/><path d="M7 13l2 2M10 10l2 2M13 7l2 2"/>',
        'camion' => '<path d="M2 6h11v10H2zM13 9h4l3 3v4h-7z"/><circle cx="6.5" cy="17.5" r="1.8"/><circle cx="16.5" cy="17.5" r="1.8"/>',
        'inbox' => '<path d="M3 13l3-8h12l3 8"/><path d="M3 13v6h18v-6h-5l-1.5 2h-5L8 13z"/>',
        'cart' => '<circle cx="9" cy="20" r="1.5"/><circle cx="18" cy="20" r="1.5"/><path d="M2 3h3l2.6 11.4a1.5 1.5 0 0 0 1.5 1.1h8.4a1.5 1.5 0 0 0 1.5-1.1L21 7H6"/>',
        'shield' => '<path d="M12 3l8 3v6c0 4.5-3.2 8-8 9-4.8-1-8-4.5-8-9V6z"/><path d="M9 12l2 2 4-4"/>',
        'ruta' => '<circle cx="6" cy="18" r="2"/><circle cx="18" cy="6" r="2"/><path d="M8 18h7a3 3 0 0 0 0-6H9a3 3 0 0 1 0-6h7"/>',
                'map' => '<path d="M9 4 3 6.5v13L9 17l6 3 6-2.5v-13L15 7 9 4z"/><path d="M9 4v13M15 7v13"/>',
    ];

    $ambos = ['encargado', 'gerencia'];

    $menu = [
        ['title' => null, 'detalles' => [
            ['label' => 'Inicio', 'ruta' => 'dashboard', 'match' => 'dashboard', 'icon' => 'home', 'roles' => ['gerencia', 'encargado', 'chofer'], 'sprint' => null],
        ]],

        ['title' => 'Operación', 'detalles' => [
            ['label' => 'Importaciones', 'ruta' => 'importaciones.index', 'match' => 'importaciones.*', 'icon' => 'inbox', 'roles' => $ambos, 'sprint' => 'S3'],
            ['label' => 'Pedidos', 'ruta' => 'pedidos.index', 'match' => 'pedidos.*', 'icon' => 'cart', 'roles' => $ambos, 'sprint' => 'S4'],
            ]],
        
        ['title' => 'Logística', 'detalles' => [
            ['label' => 'Mapa de pedidos', 'ruta' => 'logistica.mapa', 'match' => 'logistica.*', 'icon' => 'map', 'roles' => $ambos, 'sprint' => 'S5'],
            ['label' => 'Rutas', 'ruta' => 'rutas.index', 'match' => 'rutas.*', 'icon' => 'ruta', 'roles' => $ambos, 'sprint' => 'S5'],
        ]],
        
        ['title' => 'Liquidación', 'detalles' => [
            ['label' => 'Devoluciones', 'ruta' => 'liquidacion.index', 'match' => 'liquidacion.*', 'icon' => 'devolucion', 'roles' => $ambos, 'sprint' => 'S7'],
            ['label' => 'Saldos pendientes', 'ruta' => 'pedidos-pendientes.index', 'match' => 'pedidos-pendientes.*', 'icon' => 'saldos', 'roles' => $ambos, 'sprint' => 'S7'],
        ]],
        ['title' => 'Catálogos', 'detalles' => [
            ['label' => 'Clientes', 'ruta' => 'clientes.index', 'match' => 'clientes.*', 'icon' => 'building', 'roles' => $ambos, 'sprint' => 'S3'],
            ['label' => 'Productos', 'ruta' => 'productos.index', 'match' => 'productos.*', 'icon' => 'box', 'roles' => $ambos, 'sprint' => 'S3'],
            ['label' => 'Categorías', 'ruta' => 'categorias.index', 'match' => 'categorias.*', 'icon' => 'tag', 'roles' => $ambos, 'sprint' => 'S3'],
            ['label' => 'Unidades', 'ruta' => 'unidades.index', 'match' => 'unidades.*', 'icon' => 'ruler', 'roles' => $ambos, 'sprint' => 'S3'],
            ['label' => 'Proveedores', 'ruta' => 'proveedores.index', 'match' => 'proveedores.*', 'icon' => 'usuarios', 'roles' => $ambos, 'sprint' => 'S3'],
            ['label' => 'Camiones', 'ruta' => 'camiones.index', 'match' => 'camiones.*', 'icon' => 'camion', 'roles' => $ambos, 'sprint' => 'S3'],
        ]],
        ['title' => 'Administración', 'detalles' => [
            ['label' => 'Usuarios', 'ruta' => 'usuarios.index', 'match' => 'usuarios.*', 'icon' => 'usuarios', 'roles' => ['gerencia'], 'sprint' => 'S3'],
        ]],
        ['title' => 'Control', 'detalles' => [
            ['label' => 'Auditoría', 'ruta' => 'auditoria.index', 'match' => 'auditoria.*', 'icon' => 'shield', 'roles' => $ambos, 'sprint' => null],
        ]],
        ['title' => 'Mi día', 'detalles' => [
            ['label' => 'Mi Ruta', 'ruta' => 'chofer.ruta', 'match' => 'chofer.*', 'icon' => 'ruta', 'roles' => ['chofer'], 'sprint' => null],
        ]],
    ];
@endphp

<aside id="sidebar"
    class="fixed inset-y-0 left-0 z-40 flex w-[248px] -translate-x-full flex-col bg-forest-dark text-white transition-transform duration-200 lg:sticky lg:top-0 lg:h-screen lg:translate-x-0">

    <div class="flex items-center gap-2.5 border-b border-white/10 px-6 py-6">
        <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-lime/90">
            <svg viewBox="0 0 24 24" class="h-5 w-5 text-forest-dark" fill="currentColor" aria-hidden="true">
                <path d="M3 13h2l1-5h12l1 5h2v2h-1.1a2.5 2.5 0 0 1-4.8 0H10.9a2.5 2.5 0 0 1-4.8 0H4v-2zm3.5 3.5a.5.5 0 1 0 0-1 .5.5 0 0 0 0 1zm11 0a.5.5 0 1 0 0-1 .5.5 0 0 0 0 1zM7.3 10h9.4l-.6-3H7.9l-.6 3z"/>
            </svg>
        </div>
        <div class="leading-tight">
            <p class="font-display text-sm font-bold text-white">SIG-REFF</p>
        </div>
    </div>

    <nav class="flex-1 space-y-1 overflow-y-auto px-3 py-5">
        @foreach ($menu as $seccion)
            @php
                $detalles = collect($seccion['detalles'])->filter(fn ($detalle) => in_array($rol, $detalle['roles'], true));
            @endphp

            @if ($detalles->isNotEmpty())
                @if ($seccion['title'])
                    <p class="px-3 pb-1 pt-4 text-[11px] font-semibold uppercase tracking-wide text-cream/35">{{ $seccion['title'] }}</p>
                @endif

                @foreach ($detalles as $detalle)
                    @php $disponible = \Illuminate\Support\Facades\Route::has($detalle['ruta']); @endphp

                    @if ($disponible)
                        <a href="{{ route($detalle['ruta']) }}"
                            class="nav-link {{ request()->routeIs($detalle['match']) ? 'active' : '' }}">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $iconos[$detalle['icon']] !!}</svg>
                            {{ $detalle['label'] }}
                        </a>
                    @else
                        <span class="nav-link disabled" title="Disponible en el Sprint {{ ltrim((string) $detalle['sprint'], 'S') }}">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $iconos[$detalle['icon']] !!}</svg>
                            {{ $detalle['label'] }}
                            @if ($detalle['sprint'])
                                <span class="ml-auto rounded bg-white/10 px-1.5 py-0.5 text-[10px]">{{ $detalle['sprint'] }}</span>
                            @endif
                        </span>
                    @endif
                @endforeach
            @endif
        @endforeach
    </nav>

    <div class="border-t border-white/10 px-3 py-4">
        <div class="flex items-center gap-2.5 px-2">
            <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-lime/20 font-display text-xs font-bold text-lime">
                {{ strtoupper(substr(auth()->user()->nombre, 0, 1)) }}
            </div>
            <div class="overflow-hidden leading-tight">
                <p class="truncate text-xs font-medium text-white">{{ auth()->user()->nombre }}</p>
                <p class="text-[11px] capitalize text-cream/45">{{ $rol }}</p>
            </div>
        </div>
    </div>
</aside>
