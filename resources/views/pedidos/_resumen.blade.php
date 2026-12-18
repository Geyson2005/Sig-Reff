<x-ui.tarjeta titulo="Productos del pedido" :relleno="false">
    <div class="overflow-x-auto">
        <table class="data-table">
            <thead>
                <tr>
                    <th>SKU</th>
                    <th>Producto</th>
                    <th class="!text-right">Solicitado</th>
                    <th class="!text-right">Comprometido</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($pedido->detalles as $linea)
                    <tr>
                        <td class="font-mono text-xs text-muted">{{ $linea->producto->sku ?? '—' }}</td>
                        <td>{{ $linea->producto->nombre ?? '—' }}</td>
                        <td class="text-right font-medium text-ink">
                            {{ number_format($linea->cantidad_solicitada) }}
                            <span class="text-xs font-normal text-muted">{{ $linea->producto->unidad->abreviatura ?? '' }}</span>
                        </td>
                        <td class="text-right text-muted">{{ number_format($linea->cantidad_comprometida) }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="py-8 text-center text-muted">Este pedido no tiene productos.</td>
                    </tr>
                @endforelse
            </tbody>
            <tfoot>
                <tr class="border-t border-line bg-cream">
                    <td colspan="2" class="px-4 py-3 text-sm font-semibold text-ink">Total de unidades</td>
                    <td class="px-4 py-3 text-right font-display font-bold text-forest">{{ number_format($pedido->detalles->sum('cantidad_solicitada')) }}</td>
                    <td class="px-4 py-3 text-right font-display font-bold text-ink">{{ number_format($pedido->detalles->sum('cantidad_comprometida')) }}</td>
                </tr>
            </tfoot>
        </table>
    </div>
</x-ui.tarjeta>

@if ($pedido->estado === 'rechazado')
    <x-ui.tarjeta titulo="Pedido rechazado" class="mt-6">
        <p class="whitespace-pre-line text-sm text-ink">{{ $pedido->motivo_rechazo }}</p>
        <p class="mt-3 text-xs text-muted">
            Rechazado por {{ $pedido->rechazador->nombre ?? '—' }}
            el {{ $pedido->rechazado_en?->format('d/m/Y H:i') ?? '—' }}.
        </p>
    </x-ui.tarjeta>
@elseif ($pedido->aprobado_en)
    <x-ui.tarjeta titulo="Aprobación" class="mt-6">
        <p class="text-sm text-ink">
            Aprobado por <span class="font-medium">{{ $pedido->aprobador->nombre ?? '—' }}</span>
            el {{ $pedido->aprobado_en->format('d/m/Y H:i') }}.
        </p>
        <p class="mt-1 text-xs text-muted">Las unidades solicitadas quedaron reservadas como stock comprometido.</p>
    </x-ui.tarjeta>
@endif