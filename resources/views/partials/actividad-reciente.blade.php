@props(['registros'])

<div class="overflow-x-auto">
    <table class="data-table">
        <thead>
            <tr>
                <th>Fecha</th>
                <th>Usuario</th>
                <th>Acción</th>
                <th>Detalle</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($registros as $registro)
                <tr>
                    <td class="whitespace-nowrap text-muted">{{ $registro->created_at->format('d/m H:i') }}</td>
                    <td>{{ $registro->usuario->nombre ?? 'Sistema' }}</td>
                    <td>
                        <span class="rounded-md bg-forest-50 px-2 py-1 text-xs font-medium text-forest">{{ $registro->accion }}</span>
                    </td>
                    <td class="text-muted">
                        @if ($registro->producto)
                            {{ $registro->producto->nombre }}:
                            <span class="text-danger">{{ $registro->valor_anterior ?? '—' }}</span> →
                            <span class="text-forest">{{ $registro->valor_nuevo ?? '—' }}</span>
                        @else
                            {{ $registro->campo_modificado ?? '—' }}
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="4" class="py-8 text-center text-muted">Aún no hay actividad registrada.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>