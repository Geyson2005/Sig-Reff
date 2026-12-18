/*
 * Almacenamiento local de la aplicación del chofer (IndexedDB).
 *  - kv:    datos sueltos (hoja de ruta guardada, usuario, configuración).
 *  - queue: entregas hechas en campo que esperan ser enviadas (con su foto).
 * Funciona en la página y en el service worker. Si el navegador no ofrece IndexedDB,
 * usa la memoria (las entregas se conservan solo mientras la aplicación siga abierta).
 */
(function (entorno) {
    'use strict';

    var NOMBRE_BD = 'sigreff-driver';
    var VERSION_BD = 1;
    var memoria = { datos: {}, cola: {} };
    var promesaMotor = null;

    function abrirBase() {
        return new Promise(function (resolver, rechazar) {
            var solicitud;

            try {
                if (!entorno.indexedDB) { throw new Error('IndexedDB no disponible'); }
                solicitud = entorno.indexedDB.open(NOMBRE_BD, VERSION_BD);
            } catch (error) {
                rechazar(error);
                return;
            }

            solicitud.onupgradeneeded = function () {
                var baseDatos = solicitud.result;

                if (!baseDatos.objectStoreNames.contains('kv')) { baseDatos.createObjectStore('kv'); }

                if (!baseDatos.objectStoreNames.contains('queue')) {
                    baseDatos.createObjectStore('queue', { keyPath: 'uuid' }).createIndex('userId', 'userId');
                }
            };

            solicitud.onsuccess = function () {
                var baseDatos = solicitud.result;

                baseDatos.onversionchange = function () { baseDatos.close(); promesaMotor = null; };
                resolver(baseDatos);
            };

            solicitud.onerror = function () { rechazar(solicitud.error || new Error('No se pudo abrir la base de datos')); };
            solicitud.onblocked = function () { rechazar(new Error('Base de datos bloqueada por otra pestaña')); };
        });
    }

    function motorIndexedDb(baseDatos) {
        function ejecutar(nombreAlmacen, modo, accion) {
            return new Promise(function (resolver, rechazar) {
                var transaccion;
                var peticion;

                try {
                    transaccion = baseDatos.transaction(nombreAlmacen, modo);
                    peticion = accion(transaccion.objectStore(nombreAlmacen));
                } catch (error) {
                    rechazar(error);
                    return;
                }

                transaccion.oncomplete = function () { resolver(peticion ? peticion.result : undefined); };
                transaccion.onerror = function () { rechazar(transaccion.error || (peticion && peticion.error) || new Error('Error de almacenamiento')); };
                transaccion.onabort = function () { rechazar(transaccion.error || new Error('Transacción cancelada')); };
            });
        }

        return {
            modo: 'indexeddb',
            obtener: function (clave) { return ejecutar('kv', 'readonly', function (almacenDatos) { return almacenDatos.get(clave); }); },
            guardar: function (clave, valor) { return ejecutar('kv', 'readwrite', function (almacenDatos) { return almacenDatos.put(valor, clave); }); },
            eliminar: function (clave) { return ejecutar('kv', 'readwrite', function (almacenDatos) { return almacenDatos['delete'](clave); }); },
            guardarEntrega: function (entrega) { return ejecutar('queue', 'readwrite', function (almacenDatos) { return almacenDatos.put(Object.assign({}, entrega, { userId: entrega.usuarioId })); }); },
            obtenerEntrega: function (uuid) { return ejecutar('queue', 'readonly', function (almacenDatos) { return almacenDatos.get(uuid); }); },
            eliminarEntrega: function (uuid) { return ejecutar('queue', 'readwrite', function (almacenDatos) { return almacenDatos['delete'](uuid); }); },
            todasEntregas: function () { return ejecutar('queue', 'readonly', function (almacenDatos) { return almacenDatos.getAll(); }); }
        };
    }

    function motorMemoria() {
        return {
            modo: 'memory',
            obtener: function (clave) { return Promise.resolve(memoria.datos[clave]); },
            guardar: function (clave, valor) { memoria.datos[clave] = valor; return Promise.resolve(); },
            eliminar: function (clave) { delete memoria.datos[clave]; return Promise.resolve(); },
            guardarEntrega: function (entrega) { memoria.cola[entrega.uuid] = entrega; return Promise.resolve(); },
            obtenerEntrega: function (uuid) { return Promise.resolve(memoria.cola[uuid]); },
            eliminarEntrega: function (uuid) { delete memoria.cola[uuid]; return Promise.resolve(); },
            todasEntregas: function () {
                return Promise.resolve(Object.keys(memoria.cola).map(function (clave) { return memoria.cola[clave]; }));
            }
        };
    }

    function motor() {
        if (!promesaMotor) {
            promesaMotor = abrirBase().then(motorIndexedDb, motorMemoria);
        }

        return promesaMotor;
    }

    // Se mantienen el nombre y los almacenes de IndexedDB para conservar las entregas anteriores.
    function normalizarDatos(valor) {
        if (Array.isArray(valor)) { return valor.map(normalizarDatos); }
        if (!valor || Object.prototype.toString.call(valor) !== '[object Object]') { return valor; }

        var campos = {
            userId: 'usuarioId', routeOrderId: 'pedidoRutaId', stopCode: 'codigoParada', clientName: 'nombreCliente',
            lines: 'lineas', reason: 'motivo', notes: 'notas', photo: 'foto', deliveredAt: 'entregadoEn', capturedAt: 'capturadoEn',
            status: 'estado', attempts: 'intentos', createdAt: 'creadaEn', sentAt: 'enviadaEn', failedAt: 'fallidaEn',
            lastAttemptAt: 'ultimoIntentoEn', serverResult: 'resultadoServidor', savedAt: 'guardadaEn', data: 'datos',
            session: 'sesion', deliveries: 'entregas', route: 'ruta', routes: 'rutas', stops: 'paradas',
            route_order_id: 'pedido_ruta_id', order_id: 'pedido_id', item_id: 'detalle_id', sequence: 'secuencia',
            delivery_status: 'estado_entrega', order_status: 'estado_pedido', route_status: 'estado_ruta',
            rejected_units: 'unidades_rechazadas', duplicate: 'duplicado', result: 'resultado', at: 'en',
            code: 'codigo', date: 'fecha', client: 'cliente', name: 'nombre', address: 'direccion', phone: 'telefono',
            unit: 'unidad', committed: 'comprometido', delivered: 'entregado', rejected: 'rechazado',
            reasons: 'motivos', label: 'etiqueta', generated_at: 'generado_en', today: 'hoy', truck: 'camion'
        };
        var estados = {
            pending: 'pendiente', sent: 'enviada', failed: 'fallida', delivered: 'entregado',
            partially_delivered: 'entrega_parcial', rejected: 'rechazado', planned: 'planificada',
            in_progress: 'en_curso', completed: 'completada', cancelled: 'cancelado'
        };
        var motivos = { damaged: 'producto_danado', client_less: 'cliente_recibe_menos', wrong_order: 'pedido_incorrecto', not_received: 'no_recibido', other: 'otro' };
        var datos = {};

        Object.keys(valor).forEach(function (clave) {
            var nombre = Object.prototype.hasOwnProperty.call(campos, clave) ? campos[clave] : clave;

            if (clave !== nombre && Object.prototype.hasOwnProperty.call(valor, nombre)) { return; }

            datos[nombre] = normalizarDatos(valor[clave]);

            if (['estado', 'estado_entrega', 'estado_pedido', 'estado_ruta'].indexOf(nombre) !== -1
                && Object.prototype.hasOwnProperty.call(estados, datos[nombre])) {
                datos[nombre] = estados[datos[nombre]];
            }
            if (nombre === 'motivo' && Object.prototype.hasOwnProperty.call(motivos, datos[nombre])) {
                datos[nombre] = motivos[datos[nombre]];
            }
            if (['sesion', 'entregas', 'ruta'].indexOf(nombre) !== -1 && typeof datos[nombre] === 'string') {
                datos[nombre] = datos[nombre].replace('/chofer/api/session', '/chofer/api/sesion')
                    .replace('/chofer/api/deliveries', '/chofer/api/entregas').replace('/chofer/api/route', '/chofer/api/ruta');
            }
        });

        return datos;
    }

    entorno.AlmacenChofer = {
        modo: function () { return motor().then(function (b) { return b.modo; }); },
        obtener: function (clave) { return motor().then(function (b) { return b.obtener(clave); }).then(normalizarDatos); },
        guardar: function (clave, valor) { return motor().then(function (b) { return b.guardar(clave, valor); }); },
        eliminar: function (clave) { return motor().then(function (b) { return b.eliminar(clave); }); },

        agregarEntrega: function (entrega) { return motor().then(function (b) { return b.guardarEntrega(normalizarDatos(entrega)); }); },
        obtenerEntrega: function (uuid) { return motor().then(function (b) { return b.obtenerEntrega(uuid); }).then(normalizarDatos); },
        quitarEntrega: function (uuid) { return motor().then(function (b) { return b.eliminarEntrega(uuid); }); },

        actualizarEntrega: function (uuid, cambios) {
            return motor().then(function (b) {
                return b.obtenerEntrega(uuid).then(function (actual) {
                    if (!actual) { return null; }

                    actual = normalizarDatos(actual);

                    Object.keys(cambios).forEach(function (clave) { actual[clave] = cambios[clave]; });

                    return b.guardarEntrega(actual).then(function () { return actual; });
                });
            });
        },

        listarEntregas: function (usuarioId) {
            return motor().then(function (b) { return b.todasEntregas(); }).then(function (todas) {
                return (todas || []).map(normalizarDatos)
                    .filter(function (entrega) { return entrega.usuarioId === usuarioId; })
                    .sort(function (a, b) { return a.creadaEn < b.creadaEn ? -1 : (a.creadaEn > b.creadaEn ? 1 : 0); });
            });
        },

        solicitarPersistencia: function () {
            try {
                if (entorno.navigator && entorno.navigator.storage && entorno.navigator.storage.persist) {
                    return entorno.navigator.storage.persist();
                }
            } catch (error) { /* sin soporte */ }

            return Promise.resolve(false);
        }
    };
})(typeof self !== 'undefined' ? self : this);
