<?php

namespace App\Http\Controllers;

use App\Exceptions\ExcepcionExistenciasInsuficientes;
use App\Http\Requests\SolicitudPedido;
use App\Http\Requests\SolicitudRechazarPedido;
use App\Models\Cliente;
use App\Models\Pedido;
use App\Models\Producto;
use App\Services\ServicioAprobacionPedido;
use App\Services\ServicioPedido;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ControladorPedido extends Controller
{
    private const MIMES_PREVISUALIZABLES = ['image/jpeg', 'image/png', 'image/webp', 'application/pdf'];

    public function index(Request $solicitud): View
    {
        $busqueda = trim((string) $solicitud->input('busqueda', ''));
        $estado = (string) $solicitud->input('estado', '');
        $origen = (string) $solicitud->input('origen', '');
        $patron = '%' . addcslashes($busqueda, '%_\\') . '%';

        $pedidos = Pedido::query()
            ->with('cliente')
            ->withCount('detalles')
            ->withSum('detalles', 'cantidad_solicitada')
            ->when($busqueda !== '', function ($consulta) use ($patron) {
                $consulta->where(function ($interna) use ($patron) {
                    $interna->where('codigo', 'like', $patron)
                        ->orWhereHas('cliente', fn ($cliente) => $cliente->where('razon_social', 'like', $patron));
                });
            })
            ->when(array_key_exists($estado, Pedido::ETIQUETAS_ESTADO), fn ($consulta) => $consulta->where('estado', $estado))
            ->when(array_key_exists($origen, Pedido::ETIQUETAS_ORIGEN), fn ($consulta) => $consulta->where('origen', $origen))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('pedidos.indice', compact('pedidos'));
    }

    public function create(): View
    {
        return view('pedidos.crear', [
            'clientes' => Cliente::activo()->orderBy('razon_social')->get(['id', 'razon_social', 'ruc']),
            'productos' => Producto::activo()->with('unidad')->orderBy('nombre')->get(),
        ]);
    }

    public function store(SolicitudPedido $solicitud, ServicioPedido $servicio): RedirectResponse
    {
        $pedido = $servicio->crearManual($solicitud->validated(), $solicitud->user());

        return redirect()
            ->route('pedidos.index')
            ->with('success', "Pedido {$pedido->codigo} registrado. Quedó pendiente de revisión y aprobación.");
    }

    public function show(Pedido $pedido): View
    {
        $pedido->load(['cliente', 'creador', 'aprobador', 'rechazador', 'detalles.producto.unidad']);

        $esPendiente = $pedido->estado === 'pendiente_revision';

        return view('pedidos.mostrar', [
            'pedido' => $pedido,
            'esPendiente' => $esPendiente,
            'productos' => $esPendiente ? $this->productosRevision($pedido) : collect(),
            'textoPorProducto' => $pedido->detalles->pluck('texto_original', 'producto_id')->filter()->all(),
        ]);
    }

    public function update(
        SolicitudPedido $solicitud,
        Pedido $pedido,
        ServicioPedido $pedidos,
        ServicioAprobacionPedido $aprobaciones
    ): RedirectResponse {
        $mostrar = route('pedidos.show', $pedido);

        try {
            $pedidos->actualizarDetalles($pedido, $solicitud->validated()['detalles']);
        } catch (DomainException $excepcion) {
            return redirect($mostrar)->with('error', $excepcion->getMessage());
        }

        if ($solicitud->input('accion') !== 'approve') {
            return redirect($mostrar)->with('success', 'Cambios guardados. El pedido sigue pendiente de revisión.');
        }

        try {
            $aprobaciones->aprobar($pedido, $solicitud->user());
        } catch (ExcepcionExistenciasInsuficientes $excepcion) {
            return redirect($mostrar)->with(
                'error',
                $excepcion->getMessage() . ' Tus cambios quedaron guardados: ajusta las cantidades o repón stock con una importación.'
            );
        } catch (DomainException $excepcion) {
            return redirect($mostrar)->with('error', $excepcion->getMessage());
        }

        return redirect($mostrar)->with(
            'success',
            "Pedido {$pedido->codigo} aprobado. Las unidades quedaron reservadas como stock comprometido."
        );
    }

    public function rechazar(SolicitudRechazarPedido $solicitud, Pedido $pedido, ServicioPedido $servicio): RedirectResponse
    {
        try {
            $servicio->rechazar($pedido, $solicitud->user(), $solicitud->validated()['motivo']);
        } catch (DomainException $excepcion) {
            return redirect()->route('pedidos.show', $pedido)->with('error', $excepcion->getMessage());
        }

        return redirect()
            ->route('pedidos.show', $pedido)
            ->with('success', "Pedido {$pedido->codigo} rechazado. El motivo quedó registrado.");
    }

    public function archivo(Pedido $pedido): StreamedResponse
    {
        $disco = Storage::disk('local');

        abort_unless($pedido->ruta_archivo_original && $disco->exists($pedido->ruta_archivo_original), 404);

        $previsualizable = in_array($pedido->mime_archivo_original, self::MIMES_PREVISUALIZABLES, true);

        return $disco->response(
            $pedido->ruta_archivo_original,
            null,
            [
                'Content-Type' => $previsualizable ? $pedido->mime_archivo_original : 'application/octet-stream',
                'X-Content-Type-Options' => 'nosniff',
            ],
            $previsualizable ? 'inline' : 'attachment'
        );
    }

    private function productosRevision(Pedido $pedido): Collection
    {
        $pedidoProductoIds = $pedido->detalles->pluck('producto_id')->all();

        return Producto::query()
            ->with('unidad')
            ->where(function ($consulta) use ($pedidoProductoIds) {
                $consulta->where('esta_activo', true)->orWhereIn('id', $pedidoProductoIds);
            })
            ->orderBy('nombre')
            ->get();
    }
}