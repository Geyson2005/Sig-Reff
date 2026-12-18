@props(['accion', 'activo'])

<form method="POST" action="{{ $accion }}" class="inline">
    @csrf
    @method('PATCH')
    <button type="submit"
            @class([
                'btn !px-3 !py-1.5 !text-xs',
                'btn-danger-ghost' => $activo,
                'btn-secondary' => ! $activo,
            ])>
        {{ $activo ? 'Desactivar' : 'Activar' }}
    </button>
</form>