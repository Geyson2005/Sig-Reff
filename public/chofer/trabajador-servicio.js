/*
 * Service worker de la aplicación del chofer.
 *  - Guarda la aplicación en el teléfono para que abra sin internet.
 *  - Envía las entregas guardadas en segundo plano cuando vuelve la señal (Background Sync, donde el navegador lo ofrece).
 * Se sirve desde /chofer/sw.js, así que controla únicamente /chofer/.
 */
importScripts("/chofer/almacenamiento-local.js", "/chofer/sincronizacion.js");

var VERSION = 'v3-es';
var CACHE_INTERFAZ = 'chofer-interfaz-' + VERSION;
var CACHE_RECURSOS = 'chofer-recursos-' + VERSION;
var URL_INTERFAZ = '/chofer/ruta';
var ESPERA_INTERFAZ_MS = 4000;

self.addEventListener('install', function () {
    self.skipWaiting();
});

self.addEventListener('activate', function (evento) {
    evento.waitUntil(
        caches.keys().then(function (claves) {
            return Promise.all(claves.filter(function (clave) {
                return (clave.indexOf('driver-') === 0 || clave.indexOf('chofer-') === 0)
                    && clave !== CACHE_INTERFAZ && clave !== CACHE_RECURSOS;
            }).map(function (clave) { return caches.delete(clave); }));
        }).then(function () {
            return self.clients.claim();
        })
    );
});

function sePuedeGuardarInterfaz(respuesta) {
    return respuesta.ok
        && respuesta.status === 200
        && !respuesta.redirected
        && (respuesta.headers.get('Content-Type') || '').indexOf('text/html') === 0;
}

function interfazGuardada() {
    return caches.open(CACHE_INTERFAZ).then(function (cache) { return cache.match(URL_INTERFAZ); });
}

function alternativaSinConexion() {
    return new Response(
        '<!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
        + '<title>Sin conexión</title></head><body style="font-family:system-ui,sans-serif;padding:2rem;text-align:center;color:#142A1E;background:#F6F7F2">'
        + '<h1>Sin conexión</h1><p>Abre la aplicación con internet al menos una vez para poder usarla sin conexión.</p></body></html>',
        { status: 503, headers: { 'Content-Type': 'text/html; charset=utf-8' } }
    );
}

function respuestaInterfaz(evento) {
    var red = fetch(evento.request).then(function (respuesta) {
        if (sePuedeGuardarInterfaz(respuesta)) {
            var copia = respuesta.clone();

            caches.open(CACHE_INTERFAZ).then(function (cache) { return cache.put(URL_INTERFAZ, copia); });
        }

        return respuesta;
    });

    // La red sigue su curso aunque se haya respondido con la copia guardada.
    evento.waitUntil(red.catch(function () { return null; }));

    var espera = new Promise(function (resolver) {
        setTimeout(function () {
            interfazGuardada().then(function (guardado) {
                if (guardado) { resolver(guardado); }
            });
        }, ESPERA_INTERFAZ_MS);
    });

    return Promise.race([red, espera]).catch(function () {
        return interfazGuardada().then(function (guardado) { return guardado || alternativaSinConexion(); });
    });
}

function respuestaRecurso(solicitud) {
    return caches.open(CACHE_RECURSOS).then(function (cache) {
        return cache.match(solicitud).then(function (guardado) {
            if (guardado) { return guardado; }

            return fetch(solicitud).then(function (respuesta) {
                if (respuesta.ok) { cache.put(solicitud, respuesta.clone()); }

                return respuesta;
            });
        });
    });
}

self.addEventListener('fetch', function (evento) {
    var solicitud = evento.request;

    if (solicitud.method !== 'GET') { return; }

    var url = new URL(solicitud.url);

    if (url.origin !== self.location.origin) { return; }

    if (solicitud.mode === 'navigate' && url.pathname === URL_INTERFAZ) {
        evento.respondWith(respuestaInterfaz(evento));

        return;
    }

    if (esRecursoAplicacion(url.href)) {
        evento.respondWith(respuestaRecurso(solicitud));
    }
});

function esRecursoAplicacion(url) {
    try {
        var analizada = new URL(url, self.location.origin);

        return analizada.origin === self.location.origin
            && /^\/chofer\/[^/]+\.(?:js|css|png|svg|webp|ico)$/.test(analizada.pathname);
    } catch (error) {
        return false;
    }
}

function actualizarInterfazGuardada() {
    return fetch(URL_INTERFAZ, { credentials: 'same-origin' }).then(function (respuesta) {
        if (sePuedeGuardarInterfaz(respuesta)) {
            return caches.open(CACHE_INTERFAZ).then(function (cache) { return cache.put(URL_INTERFAZ, respuesta); });
        }

        return null;
    }).catch(function () { return null; });
}

function precargar(urls, incluirInterfaz) {
    var tareas = [
        caches.open(CACHE_RECURSOS).then(function (cache) {
            return Promise.all(urls.filter(esRecursoAplicacion).map(function (url) {
                return cache.match(url).then(function (existente) {
                    if (existente) { return null; }

                    return fetch(url, { credentials: 'same-origin' }).then(function (respuesta) {
                        return respuesta.ok ? cache.put(url, respuesta) : null;
                    });
                }).catch(function () { return null; });
            }));
        })
    ];

    if (incluirInterfaz) { tareas.push(actualizarInterfazGuardada()); }

    return Promise.all(tareas);
}

self.addEventListener('message', function (evento) {
    var datos = evento.data || {};

    if (datos.type === 'precache') {
        evento.waitUntil(precargar(Array.isArray(datos.urls) ? datos.urls : [], datos.shell === true));
    }

    // Al cerrar sesión se borra la pantalla guardada, para que no la vea la siguiente persona que use el teléfono.
    if (datos.type === 'logout') {
        evento.waitUntil(caches.delete(CACHE_INTERFAZ));
    }
});

function notificarClientes(resultado) {
    return self.clients.matchAll({ includeUncontrolled: true, type: 'window' }).then(function (ventanas) {
        ventanas.forEach(function (cliente) { cliente.postMessage({ type: 'synced', resultado: resultado }); });
    });
}

self.addEventListener('sync', function (evento) {
    if (evento.tag !== 'sync-deliveries') { return; }

    evento.waitUntil(
        self.SincronizadorChofer.sincronizarTodo().then(function (resultado) {
            return notificarClientes(resultado).then(function () {
                // Si no hubo señal o el servidor falló, se lanza un error para que el navegador reintente.
                if (resultado.detenida === 'offline' || resultado.detenida === 'server' || resultado.detenida === 'error') {
                    throw new Error('Reintentar la sincronización');
                }
            });
        })
    );
});
