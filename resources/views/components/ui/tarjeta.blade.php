@props(['titulo' => null, 'relleno' => true])

<section {{ $attributes->class(['card-panel']) }}>
    @if ($titulo)
        <header class="border-b border-line px-5 py-4">
            <h2 class="font-display font-bold text-ink">{{ $titulo }}</h2>
        </header>
    @endif
    <div @class(['p-5' => $relleno])>
        {{ $slot }}
    </div>
</section>