@props(['etiqueta', 'nombre', 'obligatorio' => false, 'ayuda' => null])

<div {{ $attributes->class(['space-y-1.5']) }}>
    <label for="{{ $nombre }}" class="block text-sm font-medium text-ink">
        {{ $etiqueta }}
        @if ($obligatorio)
            <span class="text-danger">*</span>
        @endif
    </label>

    {{ $slot }}

    @if ($ayuda)
        <p class="text-xs text-muted">{{ $ayuda }}</p>
    @endif

    @error($nombre)
        <p class="text-xs text-danger">{{ $message }}</p>
    @enderror
</div>