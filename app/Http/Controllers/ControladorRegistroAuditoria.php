<?php

namespace App\Http\Controllers;

use App\Models\RegistroAuditoria;
use App\Models\Producto;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ControladorRegistroAuditoria extends Controller
{
    public function index(Request $solicitud): View
    {
        $consulta = RegistroAuditoria::with(['usuario', 'producto'])
            ->orderByDesc('created_at')
            ->orderByDesc('id');

        if ($solicitud->filled('producto_id')) {
            $consulta->porProducto((int) $solicitud->input('producto_id'));
        }

        if ($solicitud->filled('accion')) {
            $consulta->porAccion($solicitud->input('accion'));
        }

        return view('auditoria.indice', [
            'registros' => $consulta->paginate(25)->withQueryString(),
            'productos' => Producto::orderBy('nombre')->get(['id', 'nombre', 'sku']),
            'acciones' => RegistroAuditoria::query()->select('accion')->distinct()->orderBy('accion')->pluck('accion'),
        ]);
    }
}