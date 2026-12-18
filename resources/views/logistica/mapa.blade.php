@extends('layouts.app')

@section('title', 'Mapa de pedidos')


@push('estilos')
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
        integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="">
@endpush

@section('content')

    <div class="mt-6 grid gap-6 xl:grid-cols-[1fr_22rem]">
        <x-ui.tarjeta :relleno="false" class="overflow-hidden">
            <div id="logistics-map" data-url="{{ $datosUrl }}" class="relative isolate z-0 h-[28rem] w-full lg:h-[34rem]"></div>
        </x-ui.tarjeta>

        <div class="space-y-6">
            <x-ui.tarjeta titulo="Pedidos por asignar" :relleno="false">
                <ul id="mapped-list" class="max-h-72 divide-y divide-line overflow-y-auto">
                    <li class="px-5 py-4 text-sm text-muted">Cargando…</li>
                </ul>
            </x-ui.tarjeta>

            <x-ui.tarjeta titulo="Sin geolocalizar" :relleno="false">
                <ul id="unmapped-list" class="max-h-60 divide-y divide-line overflow-y-auto">
                    <li class="px-5 py-4 text-sm text-muted">Cargando…</li>
                </ul>
            </x-ui.tarjeta>
        </div>
    </div>

    <div class="mt-4 flex flex-wrap items-center justify-between gap-3">
        <p id="map-status" class="text-xs text-muted" role="status">Cargando el mapa…</p>
        <button type="button" id="map-refresh" class="btn btn-secondary">Actualizar ahora</button>
    </div>

    <noscript>
        <p class="mt-4 text-sm text-danger">Esta pantalla necesita JavaScript para mostrar el mapa.</p>
    </noscript>

@endsection

@push('scripts')
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"
            integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>

    @verbatim
    <script>
        (function () {
            var contenedor = document.getElementById('logistics-map');

            if (!contenedor) { return; }

            var elementoEstado = document.getElementById('map-status');

            if (typeof L === 'undefined') {
                if (elementoEstado) { elementoEstado.textContent = 'No se pudo cargar el mapa. Revisa tu conexión a internet.'; }
                return;
            }

            var map = L.map(contenedor).setView([-5.19, -80.63], 9);

            L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 19,
                attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>'
            }).addTo(map);

            var marcadores = {};
            var primeraCarga = true;
            var numero = new Intl.NumberFormat('es-PE', { maximumFractionDigits: 2 });

            // Todo texto que viene de la base de datos se inserta con textContent: nunca como HTML.
            function crearNodo(etiqueta, texto, classNombre) {
                var elemento = document.createElement(etiqueta);
                if (texto !== undefined && texto !== null) { elemento.textContent = texto; }
                if (classNombre) { elemento.className = classNombre; }
                return elemento;
            }

            function urlSegura(url) {
                return typeof url === 'string' && /^https?:\/\//i.test(url) ? url : '#';
            }

            function textoCarga(pedido) {
                return numero.format(pedido.peso_kg) + ' kg · ' + numero.format(pedido.volumen_m3) + ' m³';
            }

            function contenidoEmergenteFor(pedido) {
                var box = crearNodo('div', null, 'min-w-[12rem]');
                box.appendChild(crearNodo('p', pedido.cliente, 'font-semibold'));

                var codigo = crearNodo('a', pedido.codigo, 'text-xs font-medium underline');
                codigo.href = urlSegura(pedido.url);
                box.appendChild(codigo);

                if (pedido.direccion) { box.appendChild(crearNodo('p', pedido.direccion, 'mt-1 text-xs')); }

                var lista = crearNodo('ul', null, 'mt-2 space-y-0.5 text-xs');
                pedido.detalles.forEach(function (detalle) {
                    lista.appendChild(crearNodo('li', detalle.cantidad + (detalle.unidad ? ' ' + detalle.unidad : '') + ' · ' + detalle.nombre));
                });
                box.appendChild(lista);
                box.appendChild(crearNodo('p', textoCarga(pedido), 'mt-2 text-xs font-medium'));

                return box;
            }

            function limpiarHijos(elemento) {
                while (elemento.firstChild) { elemento.removeChild(elemento.firstChild); }
            }

            function focusPedido(id) {
                var marker = marcadores[id];
                if (!marker) { return; }
                map.setView(marker.getLatLng(), Math.max(map.getZoom(), 12));
                marker.openPopup();
            }

            function mostrarMappedLista(pedidos) {
                var lista = document.getElementById('mapped-list');
                limpiarHijos(lista);

                if (!pedidos.length) {
                    lista.appendChild(crearNodo('li', 'No hay pedidos aprobados pendientes de asignar.', 'px-5 py-4 text-sm text-muted'));
                    return;
                }

                pedidos.forEach(function (pedido) {
                    var detalle = crearNodo('li');
                    var boton = crearNodo('button', null, 'flex w-full items-start justify-between gap-3 px-5 py-3 text-left hover:bg-cream');
                    boton.type = 'button';

                    var left = crearNodo('span', null, 'min-w-0');
                    left.appendChild(crearNodo('span', pedido.cliente, 'block truncate text-sm font-medium text-ink'));
                    left.appendChild(crearNodo('span', pedido.codigo, 'block font-mono text-xs text-muted'));

                    boton.appendChild(left);
                    boton.appendChild(crearNodo('span', textoCarga(pedido), 'shrink-0 text-xs text-muted'));
                    boton.addEventListener('click', function () { focusPedido(pedido.id); });

                    detalle.appendChild(boton);
                    lista.appendChild(detalle);
                });
            }

            function mostrarUnmappedLista(pedidos) {
                var lista = document.getElementById('unmapped-list');
                limpiarHijos(lista);

                if (!pedidos.length) {
                    lista.appendChild(crearNodo('li', 'Todos los pedidos tienen ubicación.', 'px-5 py-4 text-sm text-muted'));
                    return;
                }

                pedidos.forEach(function (pedido) {
                    var detalle = crearNodo('li', null, 'px-5 py-3');
                    detalle.appendChild(crearNodo('p', pedido.cliente, 'text-sm font-medium text-ink'));

                    var linea = crearNodo('p', null, 'mt-0.5 text-xs text-muted');
                    var codigo = crearNodo('a', pedido.codigo, 'font-mono underline');
                    codigo.href = urlSegura(pedido.url);
                    linea.appendChild(codigo);
                    linea.appendChild(document.createTextNode(' · ' + textoCarga(pedido)));
                    detalle.appendChild(linea);

                    if (pedido.url_editar_cliente) {
                        var fix = crearNodo('a', 'Agregar ubicación al cliente', 'mt-1 inline-block text-xs font-medium text-forest underline');
                        fix.href = urlSegura(pedido.url_editar_cliente);
                        detalle.appendChild(fix);
                    }

                    lista.appendChild(detalle);
                });
            }

            function establecerTexto(id, valor) {
                var elemento = document.getElementById(id);
                if (elemento) { elemento.textContent = valor; }
            }

            function mostrar(datos) {
                var seen = {};

                datos.con_ubicacion.forEach(function (pedido) {
                    seen[pedido.id] = true;

                    var posicion = [pedido.lat, pedido.lng];
                    var marker = marcadores[pedido.id];

                    if (!marker) {
                        marker = L.circleMarker(posicion, {
                            radius: 10, color: '#ffffff', weight: 2, fillColor: '#0B5D34', fillOpacity: 0.95
                        }).addTo(map);
                        marker.bindPopup(contenidoEmergenteFor(pedido), { maxWidth: 320 });
                        marcadores[pedido.id] = marker;
                    } else {
                        marker.setLatLng(posicion);
                        marker.setPopupContent(contenidoEmergenteFor(pedido));
                    }
                });

                Object.keys(marcadores).forEach(function (id) {
                    if (!seen[id]) {
                        map.removeLayer(marcadores[id]);
                        delete marcadores[id];
                    }
                });

                mostrarMappedLista(datos.con_ubicacion);
                mostrarUnmappedLista(datos.sin_ubicacion);

                establecerTexto('count-total', datos.totales.pedidos);
                establecerTexto('count-mapped', datos.totales.con_ubicacion);
                establecerTexto('count-unmapped', datos.totales.sin_ubicacion);
                establecerTexto('total-load', numero.format(datos.totales.peso_kg) + ' kg · ' + numero.format(datos.totales.volumen_m3) + ' m³');

                if (elementoEstado) { elementoEstado.textContent = 'Actualizado a las ' + datos.generado_en + '. Se refresca solo cada 30 segundos.'; }

                if (primeraCarga && datos.con_ubicacion.length) {
                    map.fitBounds(L.latLngBounds(datos.con_ubicacion.map(function (pedido) { return [pedido.lat, pedido.lng]; })).pad(0.25), { maxZoom: 13 });
                }

                primeraCarga = false;
            }

            function actualizar() {
                fetch(contenedor.dataset.url, {
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    credentials: 'same-origin'
                }).then(function (respuesta) {
                    if (respuesta.status === 401 || respuesta.status === 419) {
                        window.location.reload();
                        throw new Error('Sesión vencida');
                    }

                    if (!respuesta.ok) { throw new Error('Error ' + respuesta.status); }

                    return respuesta.json();
                }).then(mostrar).catch(function () {
                    if (elementoEstado) { elementoEstado.textContent = 'No se pudo actualizar el mapa. Se reintentará en 30 segundos.'; }
                });
            }

            var actualizarBoton = document.getElementById('map-refresh');
            if (actualizarBoton) { actualizarBoton.addEventListener('click', actualizar); }

            document.addEventListener('visibilitychange', function () {
                if (!document.hidden) { actualizar(); }
            });

            setInterval(function () { if (!document.hidden) { actualizar(); } }, 30000);

            actualizar();
        })();
    </script>
    @endverbatim
@endpush