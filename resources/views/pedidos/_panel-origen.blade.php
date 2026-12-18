<x-ui.tarjeta titulo="Pedido original del cliente">
    @if ($pedido->ruta_archivo_original)
        @php $mime = (string) $pedido->mime_archivo_original; @endphp

        @if (str_starts_with($mime, 'image/'))
            <a href="{{ route('pedidos.archivo', $pedido) }}" target="_blank" rel="noopener" title="Abrir en una pestaña nueva">
                <img src="{{ route('pedidos.archivo', $pedido) }}" alt="Documento enviado por el cliente"
                    class="max-h-[70vh] w-full rounded-lg border border-line bg-cream object-contain">
            </a>
        @elseif ($mime === 'application/pdf')
            <iframe src="{{ route('pedidos.archivo', $pedido) }}" title="PDF enviado por el cliente"
                    class="h-[70vh] w-full rounded-lg border border-line"></iframe>
        @else
            <a href="{{ route('pedidos.archivo', $pedido) }}" class="btn btn-secondary">Descargar archivo del cliente</a>
        @endif

        @if ($pedido->texto_original_ocr)
            <details class="mt-4">
                <summary class="cursor-pointer text-sm font-medium text-forest">Ver el texto que leyó la IA</summary>
                <pre class="mt-2 max-h-60 overflow-auto whitespace-pre-wrap rounded-lg border border-line bg-cream p-3 text-xs text-ink">{{ $pedido->texto_original_ocr }}</pre>
            </details>
        @endif

        
    @elseif ($pedido->texto_original_ocr)
        <p class="mb-2 text-sm text-muted">Mensaje de texto recibido por WhatsApp:</p>
        <pre class="max-h-[60vh] overflow-auto whitespace-pre-wrap rounded-lg border border-line bg-cream p-4 text-sm text-ink">{{ $pedido->texto_original_ocr }}</pre>

        
    @else
        <div class="rounded-lg border border-dashed border-line bg-cream px-4 py-8 text-center">
            <p class="font-medium text-ink">Pedido registrado manualmente</p>
            
        </div>
    @endif

    
</x-ui.tarjeta>