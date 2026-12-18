<?php

use App\Http\Controllers\ControladorRegistroAuditoria;
use App\Http\Controllers\Auth\ControladorSesionAutenticada;
use App\Http\Controllers\ControladorCategoria;
use App\Http\Controllers\ControladorCliente;
use App\Http\Controllers\ControladorPanelPrincipal;
use App\Http\Controllers\ControladorImportacion;
use App\Http\Controllers\ControladorPedido;
use App\Http\Controllers\ControladorPanel;
use App\Http\Controllers\ControladorProducto;
use App\Http\Controllers\ControladorProveedor;
use App\Http\Controllers\ControladorCamion;
use App\Http\Controllers\ControladorUnidad;
use App\Http\Controllers\ControladorUsuario;
use App\Http\Controllers\ControladorWebhookWhatsApp;
use App\Http\Controllers\ControladorMapaLogistico;
use App\Http\Controllers\ControladorRuta;
use App\Http\Controllers\ControladorPedidoRuta;
use App\Http\Controllers\Chofer\ControladorApiChofer;
use App\Http\Controllers\ControladorComprobanteEntrega;
use App\Http\Controllers\ControladorRecursosChofer;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ControladorDevolucion;
use App\Http\Controllers\ControladorPedidoPendiente;

/*
|--------------------------------------------------------------------------
| Rutas públicas (invitados)
|--------------------------------------------------------------------------
*/
Route::middleware('guest')->group(function () {
    Route::get('/login', [ControladorSesionAutenticada::class, 'create'])->name('login');
    Route::post('/login', [ControladorSesionAutenticada::class, 'store']);
});

Route::get('/', fn () => redirect()->route('login'));
// Webhook de WhatsApp: lo llama Meta, sin sesión. Se protege con la firma del cuerpo.
Route::get('/webhooks/whatsapp', [ControladorWebhookWhatsApp::class, 'verificar'])->name('webhooks.whatsapp.verificar');
Route::post('/webhooks/whatsapp', [ControladorWebhookWhatsApp::class, 'recibir'])->name('webhooks.whatsapp.recibir');

// Aplicación del chofer: service worker y manifiesto públicos.
Route::get('/chofer/sw.js', [ControladorRecursosChofer::class, 'trabajadorServicio'])->name('chofer.sw');
Route::get('/chofer/manifest.webmanifest', [ControladorRecursosChofer::class, 'manifiesto'])->name('chofer.manifiesto');

// Rutas autenticadas

Route::middleware(['auth', 'activo'])->group(function () {
    Route::post('/logout', [ControladorSesionAutenticada::class, 'destroy'])->name('logout');
    Route::get('/dashboard', [ControladorPanelPrincipal::class, 'index'])->name('dashboard');

    // Solo Gerencia
    Route::middleware('rol:gerencia')->group(function () {
        Route::get('/gerencia/liquidacion', [ControladorPanel::class, 'gerencia'])->name('gerencia.liquidacion');

        Route::resource('usuarios', ControladorUsuario::class)->except(['show', 'destroy']);
        Route::patch('usuarios/{usuario}/alternar', [ControladorUsuario::class, 'alternarEstado'])->name('usuarios.alternar');
    });

    // Encargado y Gerencia
    Route::middleware('rol:encargado,gerencia')->group(function () {
        Route::get('liquidacion', [ControladorDevolucion::class, 'index'])->name('liquidacion.index');
        Route::get('pedidos-pendientes', [ControladorPedidoPendiente::class, 'index'])->name('pedidos-pendientes.index');
        Route::post('pedidos-pendientes/reprogramar', [ControladorPedidoPendiente::class, 'reprogramar'])->name('pedidos-pendientes.reprogramar');
        Route::post('pedidos-pendientes/{saldo}/cancelar', [ControladorPedidoPendiente::class, 'cancelar'])->name('pedidos-pendientes.cancelar');
        Route::post('liquidacion/{detalle}/reingresar', [ControladorDevolucion::class, 'reingresar'])->name('liquidacion.reingresar');
        Route::get('/encargado/panel', [ControladorPanel::class, 'encargado'])->name('encargado.panel');
        Route::get('/auditoria', [ControladorRegistroAuditoria::class, 'index'])->name('auditoria.index');

        // Catálogos maestros 
        Route::resource('categorias', ControladorCategoria::class)->except(['show', 'destroy']);
        Route::patch('categorias/{categoria}/alternar', [ControladorCategoria::class, 'alternarEstado'])->name('categorias.alternar');

        Route::resource('unidades', ControladorUnidad::class)->parameters(['unidades' => 'unidad'])->except(['show']);

        Route::resource('clientes', ControladorCliente::class)->except(['show', 'destroy']);
        Route::patch('clientes/{cliente}/alternar', [ControladorCliente::class, 'alternarEstado'])->name('clientes.alternar');

        Route::resource('proveedores', ControladorProveedor::class)->parameters(['proveedores' => 'proveedor'])->except(['show', 'destroy']);
        Route::patch('proveedores/{proveedor}/alternar', [ControladorProveedor::class, 'alternarEstado'])->name('proveedores.alternar');

        Route::resource('productos', ControladorProducto::class)->except(['show', 'destroy']);
        Route::patch('productos/{producto}/alternar', [ControladorProducto::class, 'alternarEstado'])->name('productos.alternar');

        Route::resource('camiones', ControladorCamion::class)->parameters(['camiones' => 'camion'])->except(['show']);

        // Control de inventario 
        Route::resource('importaciones', ControladorImportacion::class)->parameters(['importaciones' => 'importacion'])->only(['index', 'create', 'store', 'show']);

        // Captura de pedidos
        Route::resource('pedidos', ControladorPedido::class)->only(['index', 'create', 'store', 'show', 'update']);
        Route::post('pedidos/{pedido}/rechazar', [ControladorPedido::class, 'rechazar'])->name('pedidos.rechazar');
        Route::get('pedidos/{pedido}/archivo', [ControladorPedido::class, 'archivo'])->name('pedidos.archivo');

        // Módulo logístico 
        Route::get('/logistica/mapa', [ControladorMapaLogistico::class, 'index'])->name('logistica.mapa');
        Route::get('/logistica/mapa/datos', [ControladorMapaLogistico::class, 'datos'])->name('logistica.mapa.datos');

        // Rutas y control de capacidad 
        Route::resource('rutas', ControladorRuta::class)->only(['index', 'create', 'store', 'show', 'edit', 'update']);
        Route::post('rutas/{ruta}/cancelar', [ControladorRuta::class, 'cancelar'])->name('rutas.cancelar');
        Route::post('rutas/{ruta}/pedidos', [ControladorPedidoRuta::class, 'store'])->name('rutas.pedidos.store');
        Route::delete('rutas/{ruta}/pedidos/{pedido}', [ControladorPedidoRuta::class, 'destroy'])->name('rutas.pedidos.destroy');

        Route::get('entregas/{comprobante}/foto', [ControladorComprobanteEntrega::class, 'foto'])->name('entregas.foto');
    });

    // Chofer
    Route::middleware('rol:chofer')->prefix('chofer')->name('chofer.')->group(function () {
        Route::get('/ruta', [ControladorPanel::class, 'chofer'])->name('ruta');

        // API de la aplicación del chofer 
        Route::prefix('api')->name('api.')->group(function () {
            Route::get('/sesion', [ControladorApiChofer::class, 'sesion'])->name('sesion');
            Route::get('/ruta', [ControladorApiChofer::class, 'rutaDeHoy'])->name('ruta');
            Route::post('/entregas', [ControladorApiChofer::class, 'guardarEntrega'])->name('entregas.store');
        });
    });
});
