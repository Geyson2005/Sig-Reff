/*
 * Envío de las entregas guardadas en el teléfono. Lo usan la página y el service worker.
 *
 * Cada entrega lleva su propio identificador (uuid): si un envío se corta y se repite, el servidor
 * reconoce que ya lo recibió y responde 200 sin duplicar nada.
 *
 * Resultado de cada intento:
 *   200/201            -> enviada (queda marcada "enviada" hasta que la hoja de ruta lo confirme)
 *   401                -> la sesión venció: se detiene todo, las entregas se conservan
 *   419, 429, 5xx      -> problema pasajero: se detiene y se reintenta más tarde
 *   otros 4xx          -> el servidor no la aceptará nunca: queda "fallida" con el motivo, para que el chofer decida
 *   sin red            -> se detiene y se reintenta cuando vuelva la señal
 */
(function (entorno) {
    'use strict';

    var enCurso = null;

    function fallo(tipoFallo, mensaje) {
        var error = new Error(mensaje || tipoFallo);
        error.tipoFallo = tipoFallo;

        return error;
    }

    function mensajeRespuesta(datos, estado) {
        if (datos && datos.errors) {
            var claves = Object.keys(datos.errors);

            if (claves.length && datos.errors[claves[0]] && datos.errors[claves[0]][0]) { return datos.errors[claves[0]][0]; }
        }

        return (datos && datos.message) || ('El servidor rechazó la entrega (' + estado + ').');
    }

    function obtenerCsrf(configuracion) {
        return fetch(configuracion.sesion, {
            headers: { 'Accept': 'application/json' },
            credentials: 'same-origin',
            cache: 'no-store'
        }).then(function (respuesta) {
            if (respuesta.status === 401) { throw fallo('auth', 'Tu sesión venció.'); }
            if (!respuesta.ok) { throw fallo('server', 'No se pudo renovar la sesión.'); }

            return respuesta.json();
        }, function () {
            throw fallo('offline', 'Sin conexión.');
        }).then(function (datos) {
            return datos.csrf;
        });
    }

    function construirFormulario(entrega) {
        var formulario = new FormData();

        formulario.append('uuid', entrega.uuid);
        formulario.append('pedido_ruta_id', String(entrega.pedidoRutaId));
        formulario.append('lineas', JSON.stringify(entrega.lineas));

        if (entrega.motivo) { formulario.append('motivo', entrega.motivo); }
        if (entrega.notas) { formulario.append('notas', entrega.notas); }

        if (entrega.gps) {
            formulario.append('latitud_gps', String(entrega.gps.lat));
            formulario.append('longitud_gps', String(entrega.gps.lng));
            formulario.append('precision_gps_m', String(entrega.gps.accuracy));
        }

        formulario.append('entregado_en', entrega.entregadoEn);

        if (entrega.capturadoEn) { formulario.append('capturado_en', entrega.capturadoEn); }

        formulario.append('foto', entrega.foto, 'guia.jpg');

        return formulario;
    }

    function enviar(configuracion, entrega, csrf) {
        return fetch(configuracion.entregas, {
            method: 'POST',
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': csrf },
            body: construirFormulario(entrega),
            credentials: 'same-origin',
            cache: 'no-store'
        }).then(function (respuesta) {
            return respuesta.json().catch(function () { return {}; }).then(function (datos) {
                return { estadoHttp: respuesta.status, datos: datos };
            });
        }, function () {
            throw fallo('offline', 'Sin conexión.');
        });
    }

    function procesarEntrega(configuracion, entrega, contexto) {
        return enviar(configuracion, entrega, contexto.csrf).then(function (resultadoHttp) {
            // El token de seguridad venció: se renueva una vez y se repite el mismo envío.
            if (resultadoHttp.estadoHttp === 419) {
                return obtenerCsrf(configuracion).then(function (csrf) {
                    contexto.csrf = csrf;

                    return enviar(configuracion, entrega, csrf);
                });
            }

            return resultadoHttp;
        }).then(function (resultadoHttp) {
            var ahora = new Date().toISOString();

            if (resultadoHttp.estadoHttp === 200 || resultadoHttp.estadoHttp === 201) {
                return entorno.AlmacenChofer.actualizarEntrega(entrega.uuid, {
                    estado: "enviada",
                    enviadaEn: ahora,
                    error: null,
                    resultadoServidor: {
                        estado_entrega: resultadoHttp.datos.estado_entrega || "entregado",
                        estado_pedido: resultadoHttp.datos.estado_pedido || null,
                        unidades_rechazadas: resultadoHttp.datos.unidades_rechazadas || 0,
                        estado_ruta: resultadoHttp.datos.estado_ruta || null,
                        duplicado: !!resultadoHttp.datos.duplicado
                    }
                }).then(function () {
                    return { resultadoEnvio: "enviada", datos: Object.assign({}, resultadoHttp.datos, { pedidoRutaId: entrega.pedidoRutaId }) };
                });
            }

            if (resultadoHttp.estadoHttp === 401) { throw fallo('auth', 'Tu sesión venció.'); }

            if (resultadoHttp.estadoHttp === 419 || resultadoHttp.estadoHttp === 429 || resultadoHttp.estadoHttp >= 500) {
                return entorno.AlmacenChofer.actualizarEntrega(entrega.uuid, {
                    intentos: (entrega.intentos || 0) + 1,
                    ultimoIntentoEn: ahora,
                    error: mensajeRespuesta(resultadoHttp.datos, resultadoHttp.estadoHttp)
                }).then(function () {
                    throw fallo('server', 'El servidor no pudo procesar el envío.');
                });
            }

            return entorno.AlmacenChofer.actualizarEntrega(entrega.uuid, {
                estado: "fallida",
                fallidaEn: ahora,
                intentos: (entrega.intentos || 0) + 1,
                error: mensajeRespuesta(resultadoHttp.datos, resultadoHttp.estadoHttp)
            }).then(function () {
                return { resultadoEnvio: "fallida" };
            });
        });
    }

    function entregasPendientes(entregas) {
        return entregas.filter(function (entrega) { return entrega.estado === "pendiente"; });
    }

    function ejecutarSincronizacion() {
        var resumen = { enviadas: 0, fallidas: 0, pendientes: 0, detenida: null, resultados: [] };

        return entorno.AlmacenChofer.obtener('meta:user').then(function (usuario) {
            if (!usuario || !usuario.id) { return null; }

            return entorno.AlmacenChofer.obtener('config').then(function (configuracion) {
                if (!configuracion) { return null; }

                return entorno.AlmacenChofer.listarEntregas(usuario.id).then(function (entregas) {
                    var pendientes = entregasPendientes(entregas);

                    if (!pendientes.length) { return null; }

                    var contexto = { csrf: null };

                    return obtenerCsrf(configuracion).then(function (csrf) {
                        contexto.csrf = csrf;

                        // Una por una y en el orden en que se hicieron.
                        return pendientes.reduce(function (secuencia, entrega) {
                            return secuencia.then(function () {
                                return procesarEntrega(configuracion, entrega, contexto).then(function (resultado) {
                                    if (resultado.resultadoEnvio === "enviada") {
                                        resumen.enviadas += 1;
                                        resumen.resultados.push(resultado.datos);
                                    } else {
                                        resumen.fallidas += 1;
                                    }
                                });
                            });
                        }, Promise.resolve());
                    });
                });
            });
        }).catch(function (error) {
            resumen.detenida = error && error.tipoFallo ? error.tipoFallo : 'error';
        }).then(function () {
            return entorno.AlmacenChofer.obtener('meta:user').then(function (usuario) {
                if (!usuario || !usuario.id) { return resumen; }

                return entorno.AlmacenChofer.listarEntregas(usuario.id).then(function (entregas) {
                    resumen.pendientes = entregasPendientes(entregas).length;

                    return resumen;
                });
            }).catch(function () { return resumen; });
        });
    }

    function sincronizarTodo() {
        if (!enCurso) {
            enCurso = ejecutarSincronizacion().then(function (resumen) {
                enCurso = null;

                return resumen;
            }, function (error) {
                enCurso = null;

                throw error;
            });
        }

        return enCurso;
    }

    entorno.SincronizadorChofer = { sincronizarTodo: sincronizarTodo };
})(typeof self !== 'undefined' ? self : this);
