(function () {
    "use strict";

    var raiz = document.getElementById("app");

    if (!raiz) {
        return;
    }

    var almacen = window.AlmacenChofer;
    var sincronizador = window.SincronizadorChofer;

    if (!almacen || !sincronizador) {
        raiz.textContent =
            "No se pudieron cargar los componentes de la aplicación. Recarga la página.";
        return;
    }

    var urls = {
        ruta: raiz.getAttribute("data-route-url"),
        sesion: raiz.getAttribute("data-session-url"),
        entregas: raiz.getAttribute("data-deliveries-url"),
        ingreso: raiz.getAttribute("data-login-url"),
        sw: raiz.getAttribute("data-sw-url"),
        alcanceSw: raiz.getAttribute("data-sw-scope"),
    };
    var usuarioId = parseInt(raiz.getAttribute("data-user-id"), 10);
    var nombreUsuario = raiz.getAttribute("data-user") || "";

    var LADO_MAXIMO = 1600; // lado mayor de la foto, en píxeles
    var CALIDAD_JPEG = 0.82; // calidad de la foto
    var INTERVALO_SINCRONIZACION_MS = 30000; // cada cuánto se reintenta enviar lo pendiente
    var ESPERA_RUTA_MS = 10000; // si la hoja de ruta no llega en este tiempo, se usa la guardada

    var ENTREGA = {
        pendiente: { etiqueta: "Pendiente", tono: "gray" },
        en_cola: { etiqueta: "Por enviar", tono: "amber" },
        fallida: { etiqueta: "No se pudo enviar", tono: "red" },
        entregado: { etiqueta: "Entregado", tono: "green" },
        entrega_parcial: { etiqueta: "Entrega parcial", tono: "amber" },
        rechazado: { etiqueta: "Rechazado", tono: "amber" },
    };

    var ESTADOS_RUTA = {
        planificada: "Por iniciar",
        en_curso: "En curso",
        completada: "Completada",
        cancelado: "Cancelada",
    };

    var ICONOS = {
        camera: "M4 7h3l2-3h6l2 3h3a1 1 0 0 1 1 1v11a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1V8a1 1 0 0 1 1-1z M12 17a4 4 0 1 0 0-8 4 4 0 0 0 0 8z",
        back: "M15 5l-7 7 7 7",
        phone: "M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2z",
        pin: "M12 21s7-6.2 7-11a7 7 0 0 0-14 0c0 4.8 7 11 7 11z M12 12a2.5 2.5 0 1 0 0-5 2.5 2.5 0 0 0 0 5z",
        refresh: "M20 11a8 8 0 1 0-2.3 5.7 M20 4v7h-7",
        logout: "M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4 M16 17l5-5-5-5 M21 12H9",
        chevron: "M9 5l7 7-7 7",
    };

    var estadoAplicacion = {
        datos: null, // hoja de ruta (del servidor o la guardada en el teléfono)
        datosEn: null, // cuándo se obtuvo esa hoja de ruta
        desdeCache: false, // true si no se pudo actualizar y se muestra la guardada
        cola: [], // entregas de este chofer guardadas en el teléfono
        sincronizando: false,
        almacenamiento: "indexeddb",
        vista: "inicio", // 'inicio' | 'parada'
        paradaId: null,
        borrador: null, // borrador de la parada abierta
        borradores: {}, // borradores por parada (se conservan al volver a la lista)
        cargando: true,
        error: "",
        aviso: "",
        conectado: navigator.onLine !== false,
        sesionVencida: false,
    };

    var interfaz = { filas: {} }; // referencias a elementos del detalle de la parada
    var camara = { flujo: null, superposicion: null };
    var temporizadorAviso = null;
    var temporizadorSincronizacion = null;

    function sinAccion() {}

    function crearElemento(etiqueta, atributos, hijos) {
        var elemento = document.createElement(etiqueta);

        if (atributos) {
            Object.keys(atributos).forEach(function (clave) {
                var valor = atributos[clave];

                if (valor === null || valor === undefined || valor === false) {
                    return;
                }

                if (clave === "class") {
                    elemento.className = valor;
                } else if (clave === "text") {
                    elemento.textContent = valor;
                } else if (clave === "value") {
                    elemento.value = valor;
                } else if (clave.slice(0, 2) === "on") {
                    elemento.addEventListener(clave.slice(2), valor);
                } else {
                    elemento.setAttribute(clave, valor === true ? "" : valor);
                }
            });
        }

        (hijos || []).forEach(function (hijo) {
            if (hijo === null || hijo === undefined || hijo === false) {
                return;
            }
            elemento.appendChild(
                typeof hijo === "string" ? document.createTextNode(hijo) : hijo,
            );
        });

        return elemento;
    }

    function icono(nombre) {
        var espacioNombres = "http://www.w3.org/2000/svg";
        var svg = document.createElementNS(espacioNombres, "svg");
        var trazado = document.createElementNS(espacioNombres, "path");

        svg.setAttribute("viewBox", "0 0 24 24");
        svg.setAttribute("width", "22");
        svg.setAttribute("height", "22");
        svg.setAttribute("fill", "none");
        svg.setAttribute("stroke", "currentColor");
        svg.setAttribute("stroke-width", "2");
        svg.setAttribute("stroke-linecap", "round");
        svg.setAttribute("stroke-linejoin", "round");
        svg.setAttribute("aria-hidden", "true");
        trazado.setAttribute("d", ICONOS[nombre]);
        svg.appendChild(trazado);

        return svg;
    }

    function limpiar(elemento) {
        while (elemento.firstChild) {
            elemento.removeChild(elemento.firstChild);
        }
    }

    function limitar(valor, maximo) {
        if (isNaN(valor) || valor < 0) {
            return 0;
        }
        return valor > maximo ? maximo : valor;
    }

    function pluralizar(cantidad, singular, plural) {
        return cantidad + " " + (cantidad === 1 ? singular : plural);
    }

    function formatearFecha(fechaIso) {
        var fecha = new Date(fechaIso);

        if (isNaN(fecha.getTime())) {
            return "";
        }

        return fecha.toLocaleString("es-PE", {
            day: "2-digit",
            month: "2-digit",
            year: "numeric",
            hour: "2-digit",
            minute: "2-digit",
        });
    }

    function uuid() {
        if (window.crypto && typeof window.crypto.randomUUID === "function") {
            return window.crypto.randomUUID();
        }

        var bytes = new Uint8Array(16);

        if (window.crypto && window.crypto.getRandomValues) {
            window.crypto.getRandomValues(bytes);
        } else {
            for (var i = 0; i < 16; i++) {
                bytes[i] = Math.floor(Math.random() * 256);
            }
        }

        bytes[6] = (bytes[6] & 0x0f) | 0x40;
        bytes[8] = (bytes[8] & 0x3f) | 0x80;

        var hexadecimal = [];
        for (var j = 0; j < 16; j++) {
            hexadecimal.push((bytes[j] + 0x100).toString(16).slice(1));
        }

        return (
            hexadecimal.slice(0, 4).join("") +
            "-" +
            hexadecimal.slice(4, 6).join("") +
            "-" +
            hexadecimal.slice(6, 8).join("") +
            "-" +
            hexadecimal.slice(8, 10).join("") +
            "-" +
            hexadecimal.slice(10, 16).join("")
        );
    }

    function urlMapa(cliente) {
        if (
            typeof cliente.lat === "number" &&
            typeof cliente.lng === "number"
        ) {
            return (
                "https://www.google.com/maps/dir/?api=1&destination=" +
                encodeURIComponent(cliente.lat + "," + cliente.lng)
            );
        }

        if (cliente.direccion) {
            return (
                "https://www.google.com/maps/search/?api=1&query=" +
                encodeURIComponent(cliente.direccion)
            );
        }

        return null;
    }

    function esFaltaEspacio(error) {
        return (
            !!error &&
            (error.name === "QuotaExceededError" || error.code === 22)
        );
    }

    function establecerConexion(valor) {
        if (estadoAplicacion.conectado === valor) {
            return;
        }

        estadoAplicacion.conectado = valor;
        actualizarConexion();

        if (valor) {
            programarSincronizacion(500);
        }
        if (estadoAplicacion.vista === "parada" && estadoAplicacion.borrador) {
            actualizarInterfazParada();
        }
    }

    function errorApi(mensaje, estado, datos) {
        var error = new Error(mensaje);
        error.estadoHttp = estado;
        error.datos = datos || null;

        return error;
    }

    function primerMensaje(datos, alternativo) {
        if (datos && datos.errors) {
            var claves = Object.keys(datos.errors);

            if (
                claves.length &&
                datos.errors[claves[0]] &&
                datos.errors[claves[0]][0]
            ) {
                return datos.errors[claves[0]][0];
            }
        }

        return (datos && datos.message) || alternativo;
    }

    function solicitar(metodo, url) {
        var controlador =
            typeof AbortController === "function"
                ? new AbortController()
                : null;
        var temporizador = controlador
            ? window.setTimeout(function () {
                  controlador.abort();
              }, ESPERA_RUTA_MS)
            : null;

        function terminar() {
            if (temporizador) {
                window.clearTimeout(temporizador);
            }
        }

        return fetch(url, {
            method: metodo,
            headers: {
                Accept: "application/json",
                "X-Requested-With": "XMLHttpRequest",
            },
            credentials: "same-origin",
            cache: "no-store",
            signal: controlador ? controlador.signal : undefined,
        })
            .then(
                function (respuesta) {
                    establecerConexion(true);

                    return respuesta
                        .json()
                        .catch(function () {
                            return {};
                        })
                        .then(function (datos) {
                            if (respuesta.status === 401) {
                                throw errorApi(
                                    "Tu sesión venció. Inicia sesión de nuevo.",
                                    401,
                                    datos,
                                );
                            }

                            if (!respuesta.ok) {
                                throw errorApi(
                                    primerMensaje(
                                        datos,
                                        "No se pudo completar la operación (" +
                                            respuesta.status +
                                            ").",
                                    ),
                                    respuesta.status,
                                    datos,
                                );
                            }

                            return datos;
                        });
                },
                function (error) {
                    establecerConexion(false);

                    throw error;
                },
            )
            .then(
                function (datos) {
                    terminar();

                    return datos;
                },
                function (error) {
                    terminar();

                    throw error;
                },
            );
    }

    /* ---------- Hoja de ruta ---------- */

    function todasLasParadas() {
        var lista = [];

        if (estadoAplicacion.datos) {
            estadoAplicacion.datos.rutas.forEach(function (ruta) {
                ruta.paradas.forEach(function (parada) {
                    lista.push({ ruta: ruta, parada: parada });
                });
            });
        }

        return lista;
    }

    function buscarParada(id) {
        var lista = todasLasParadas();

        for (var i = 0; i < lista.length; i++) {
            if (lista[i].parada.pedido_ruta_id === id) {
                return lista[i];
            }
        }

        return null;
    }

    function etiquetaMotivo(codigo) {
        var etiqueta = codigo;

        if (estadoAplicacion.datos && estadoAplicacion.datos.motivos) {
            estadoAplicacion.datos.motivos.forEach(function (motivo) {
                if (motivo.codigo === codigo) {
                    etiqueta = motivo.etiqueta;
                }
            });
        }

        return etiqueta;
    }

    function guardarCopiaRuta(datos) {
        return almacen
            .guardar("snapshot:" + usuarioId, {
                guardadaEn: new Date().toISOString(),
                datos: datos,
            })
            .catch(sinAccion);
    }

    function cargarCopiaRuta() {
        return almacen.obtener("snapshot:" + usuarioId).catch(function () {
            return null;
        });
    }

    function actualizarVista() {
        if (
            estadoAplicacion.sesionVencida ||
            estadoAplicacion.vista === "inicio" ||
            !estadoAplicacion.borrador
        ) {
            mostrar();
        }
    }

    function cargarRuta(silencioso) {
        if (!silencioso && !estadoAplicacion.datos) {
            estadoAplicacion.cargando = true;
            mostrar();
        }

        return solicitar("GET", urls.ruta)
            .then(function (datos) {
                estadoAplicacion.datos = datos;
                estadoAplicacion.datosEn = new Date().toISOString();
                estadoAplicacion.desdeCache = false;
                estadoAplicacion.error = "";
                estadoAplicacion.cargando = false;

                return guardarCopiaRuta(datos);
            })
            .catch(function (error) {
                estadoAplicacion.cargando = false;

                if (error && error.estadoHttp === 401) {
                    estadoAplicacion.sesionVencida = true;
                    return null;
                }

                // Ya hay una hoja de ruta (la de la última vez): se sigue trabajando con ella.
                if (estadoAplicacion.datos) {
                    estadoAplicacion.desdeCache = true;
                    return null;
                }

                return cargarCopiaRuta().then(function (copiaRuta) {
                    if (copiaRuta && copiaRuta.datos) {
                        estadoAplicacion.datos = copiaRuta.datos;
                        estadoAplicacion.datosEn = copiaRuta.guardadaEn;
                        estadoAplicacion.desdeCache = true;
                        return;
                    }

                    estadoAplicacion.error =
                        error && error.estadoHttp
                            ? error.message
                            : "No hay conexión y todavía no hay una hoja de ruta guardada. Conéctate a internet una vez para descargarla.";
                });
            })
            .then(function () {
                actualizarVista();
            });
    }

    function mostrarAviso(texto) {
        estadoAplicacion.aviso = texto;
        window.clearTimeout(temporizadorAviso);
        temporizadorAviso = window.setTimeout(function () {
            estadoAplicacion.aviso = "";
            actualizarVista();
        }, 8000);

        actualizarVista();
    }

    /* ---------- Entregas guardadas en el teléfono ---------- */

    function actualizarCola() {
        return almacen
            .listarEntregas(usuarioId)
            .then(function (lista) {
                estadoAplicacion.cola = lista;
            })
            .catch(function () {
                estadoAplicacion.cola = [];
            });
    }

    function entregaEnCola(pedidoRutaId) {
        for (var i = 0; i < estadoAplicacion.cola.length; i++) {
            if (estadoAplicacion.cola[i].pedidoRutaId === pedidoRutaId) {
                return estadoAplicacion.cola[i];
            }
        }

        return null;
    }

    function contarPorEstado(estado) {
        return estadoAplicacion.cola.filter(function (entrega) {
            return entrega.estado === estado;
        }).length;
    }

    function contarPendientes() {
        return contarPorEstado("pendiente");
    }

    function contarFallidas() {
        return contarPorEstado("fallida");
    }

    function estadoEfectivo(parada) {
        var entrega = entregaEnCola(parada.pedido_ruta_id);

        if (!entrega) {
            return parada.estado_entrega;
        }
        if (entrega.estado === "fallida") {
            return "fallida";
        }
        if (entrega.estado === "enviada") {
            return (
                (entrega.resultadoServidor &&
                    entrega.resultadoServidor.estado_entrega) ||
                "entregado"
            );
        }

        return "en_cola";
    }

    function requiereAtencion(estado) {
        return estado === "pendiente" || estado === "fallida";
    }

    function depurarEnviadas() {
        var tareas = [];

        estadoAplicacion.cola.forEach(function (entrega) {
            if (entrega.estado !== "enviada") {
                return;
            }

            var encontrada = buscarParada(entrega.pedidoRutaId);
            var antigua =
                entrega.enviadaEn &&
                Date.now() - new Date(entrega.enviadaEn).getTime() >
                    7 * 86400000;
            var confirmada =
                !estadoAplicacion.desdeCache &&
                encontrada &&
                encontrada.parada.estado_entrega !== "pendiente";

            if (antigua || confirmada) {
                tareas.push(almacen.quitarEntrega(entrega.uuid));
            }
        });

        return Promise.all(tareas).then(actualizarCola);
    }

    /* ---------- Envío de lo pendiente ---------- */

    function programarSincronizacion(demora) {
        window.clearTimeout(temporizadorSincronizacion);
        temporizadorSincronizacion = window.setTimeout(function () {
            sincronizarAhora("auto");
        }, demora);
    }

    function registrarSincronizacionFondo() {
        if (!("serviceWorker" in navigator)) {
            return;
        }

        navigator.serviceWorker.ready
            .then(function (registro) {
                if (
                    registro.sync &&
                    typeof registro.sync.register === "function"
                ) {
                    return registro.sync.register("sync-deliveries");
                }

                return null;
            })
            .catch(sinAccion);
    }

    function avisoResultado(resultado) {
        if (resultado.duplicado) {
            return "Esa entrega ya estaba registrada.";
        }

        var texto =
            resultado.unidades_rechazadas > 0
                ? "Entrega registrada con " +
                  pluralizar(
                      resultado.unidades_rechazadas,
                      "unidad rechazada",
                      "unidades rechazadas",
                  ) +
                  "."
                : "Entrega registrada.";

        if (resultado.estado_ruta === "completada") {
            texto += " ¡Ruta completada!";
        }

        return texto;
    }

    function avisoSincronizacion(resumen) {
        var partes = [];

        if (resumen.enviadas === 1 && resumen.resultados[0]) {
            partes.push(avisoResultado(resumen.resultados[0]));
        } else if (resumen.enviadas > 1) {
            var completada = resumen.resultados.some(function (resultado) {
                return resultado.estado_ruta === "completada";
            });

            partes.push(
                resumen.enviadas +
                    " entregas enviadas." +
                    (completada ? " ¡Ruta completada!" : ""),
            );
        }

        if (resumen.fallidas > 0) {
            partes.push(
                pluralizar(
                    resumen.fallidas,
                    "entrega no se pudo registrar",
                    "entregas no se pudieron registrar",
                ) + ". Abre la parada para ver el motivo.",
            );
        }

        return partes.join(" ");
    }

    function despuesSincronizacion(resumen, origen) {
        if (resumen.detenida === "auth") {
            estadoAplicacion.sesionVencida = true;
            mostrar();

            return null;
        }

        if (resumen.detenida === "offline") {
            establecerConexion(false);
        } else if (resumen.enviadas > 0 || resumen.fallidas > 0) {
            establecerConexion(true);
        }

        var mensaje = avisoSincronizacion(resumen);

        if (resumen.detenida === "server" || resumen.detenida === "error") {
            mensaje =
                (mensaje ? mensaje + " " : "") +
                "El servidor no respondió bien. Se reintentará en un momento.";
        } else if (resumen.detenida === "offline" && origen === "user") {
            mensaje = "Sin conexión: se enviará cuando haya señal.";
        }

        if (mensaje) {
            mostrarAviso(mensaje);
        } else {
            actualizarVista();
        }

        if (resumen.enviadas > 0) {
            return cargarRuta(true).then(depurarEnviadas).then(actualizarVista);
        }

        return null;
    }

    function sincronizarAhora(origen) {
        if (
            estadoAplicacion.sincronizando ||
            estadoAplicacion.sesionVencida ||
            contarPendientes() === 0
        ) {
            return Promise.resolve();
        }
        if (origen !== "user" && navigator.onLine === false) {
            return Promise.resolve();
        }

        estadoAplicacion.sincronizando = true;
        actualizarVista();

        return sincronizador
            .sincronizarTodo()
            .then(function (resumen) {
                estadoAplicacion.sincronizando = false;

                return actualizarCola().then(function () {
                    return despuesSincronizacion(resumen, origen);
                });
            })
            .catch(function () {
                estadoAplicacion.sincronizando = false;
                actualizarVista();
            });
    }

    /* ---------- Borrador de la entrega ---------- */

    function nuevoBorrador(parada) {
        var lineas = {};

        parada.lineas.forEach(function (linea) {
            lineas[linea.detalle_id] = linea.comprometido;
        });

        return {
            pedidoRutaId: parada.pedido_ruta_id,
            uuid: uuid(), // identificador único: un reintento no duplica la entrega
            lineas: lineas,
            motivo: "",
            notas: "",
            foto: null,
            urlFoto: null,
            capturadoEn: null,
            gps: null,
            estadoGps: "pendiente",
            guardando: false,
            error: "",
        };
    }

    function asegurarBorrador(parada) {
        estadoAplicacion.borrador =
            estadoAplicacion.borradores[parada.pedido_ruta_id] ||
            (estadoAplicacion.borradores[parada.pedido_ruta_id] =
                nuevoBorrador(parada));
        leerGps(estadoAplicacion.borrador);
    }

    function descartarBorrador(pedidoRutaId) {
        var borrador = estadoAplicacion.borradores[pedidoRutaId];

        if (borrador && borrador.urlFoto) {
            URL.revokeObjectURL(borrador.urlFoto);
        }

        delete estadoAplicacion.borradores[pedidoRutaId];
    }

    function totales(parada, borrador) {
        var comprometido = 0;
        var entregado = 0;

        parada.lineas.forEach(function (linea) {
            comprometido += linea.comprometido;
            entregado += borrador.lineas[linea.detalle_id];
        });

        return {
            comprometido: comprometido,
            entregado: entregado,
            rechazado: comprometido - entregado,
        };
    }

    function validar(parada, borrador) {
        var totalesEntrega = totales(parada, borrador);

        if (!parada.lineas.length) {
            return "Este pedido no tiene productos para entregar. Avisa al Encargado.";
        }
        if (!borrador.foto) {
            return "Falta la foto de la guía firmada o sellada.";
        }
        if (totalesEntrega.rechazado > 0 && !borrador.motivo) {
            return "Selecciona el motivo del rechazo.";
        }
        if (
            totalesEntrega.rechazado > 0 &&
            borrador.motivo === "otro" &&
            borrador.notas.trim() === ""
        ) {
            return "Describe el motivo en las notas.";
        }

        return "";
    }

    function etiquetaEnvio(totalesEntrega) {
        if (totalesEntrega.rechazado === 0) {
            return "Marcar como entregado";
        }
        if (totalesEntrega.entregado === 0) {
            return "Registrar rechazo total";
        }

        return "Registrar entrega parcial";
    }

    /* ---------- Ubicación (GPS) ---------- */

    function leerGps(borrador) {
        if (!("geolocation" in navigator)) {
            if (!borrador.gps) {
                borrador.estadoGps = "unavailable";
            }
            return;
        }

        borrador.estadoGps = borrador.gps ? "ok" : "pendiente";

        navigator.geolocation.getCurrentPosition(
            function (posicion) {
                borrador.gps = {
                    lat: posicion.coords.latitude,
                    lng: posicion.coords.longitude,
                    accuracy: posicion.coords.accuracy,
                };
                borrador.estadoGps = "ok";
                actualizarIndicadorGps();
            },
            function (error) {
                if (!borrador.gps) {
                    borrador.estadoGps =
                        error && error.code === 1 ? "denied" : "unavailable";
                }
                actualizarIndicadorGps();
            },
            { enableHighAccuracy: true, timeout: 12000, maximumAge: 30000 },
        );
    }

    function textoGps(borrador) {
        if (borrador.estadoGps === "ok" && borrador.gps) {
            return (
                "Ubicación lista (±" + Math.round(borrador.gps.accuracy) + " m)"
            );
        }
        if (borrador.estadoGps === "denied") {
            return "Ubicación bloqueada: la entrega se registrará sin coordenadas.";
        }
        if (borrador.estadoGps === "unavailable") {
            return "Sin ubicación: la entrega se registrará sin coordenadas.";
        }

        return "Buscando ubicación…";
    }

    function actualizarIndicadorGps() {
        var borrador = estadoAplicacion.borrador;

        if (!interfaz.gps || !interfaz.gps.isConnected || !borrador) {
            return;
        }

        interfaz.gps.textContent = textoGps(borrador);
        interfaz.gps.className =
            "gps is-" +
            (borrador.estadoGps === "ok"
                ? "ok"
                : borrador.estadoGps === "pendiente"
                  ? "wait"
                  : "warn");
    }

    /* ---------- Foto de la guía ---------- */

    function dibujarImagen(origen, ancho, alto, terminado) {
        var escala = Math.min(1, LADO_MAXIMO / Math.max(ancho, alto));
        var lienzo = document.createElement("canvas");

        lienzo.width = Math.max(1, Math.round(ancho * escala));
        lienzo.height = Math.max(1, Math.round(alto * escala));
        lienzo
            .getContext("2d")
            .drawImage(origen, 0, 0, lienzo.width, lienzo.height);
        lienzo.toBlob(
            function (imagenBinaria) {
                terminado(imagenBinaria);
            },
            "image/jpeg",
            CALIDAD_JPEG,
        );
    }

    function establecerFoto(borrador, imagenBinaria) {
        if (borrador.urlFoto) {
            URL.revokeObjectURL(borrador.urlFoto);
        }

        borrador.foto = imagenBinaria;
        borrador.urlFoto = URL.createObjectURL(imagenBinaria);
        borrador.capturadoEn = new Date().toISOString();
        borrador.error = "";

        leerGps(borrador); // se refresca la posición al momento de la foto
        actualizarInterfazParada();
    }

    function falloFoto(borrador, mensaje) {
        borrador.error = mensaje;
        actualizarInterfazParada();
    }

    function cerrarCamara() {
        if (camara.flujo) {
            camara.flujo.getTracks().forEach(function (pista) {
                pista.stop();
            });
            camara.flujo = null;
        }

        if (camara.superposicion && camara.superposicion.parentNode) {
            camara.superposicion.parentNode.removeChild(camara.superposicion);
        }

        camara.superposicion = null;
    }

    function iniciarCaptura(borrador) {
        cerrarCamara();

        if (
            !navigator.mediaDevices ||
            typeof navigator.mediaDevices.getUserMedia !== "function"
        ) {
            seleccionarArchivo(borrador);
            return;
        }

        navigator.mediaDevices
            .getUserMedia({
                video: {
                    facingMode: { ideal: "environment" },
                    width: { ideal: 1920 },
                    height: { ideal: 1080 },
                },
                audio: false,
            })
            .then(function (flujo) {
                mostrarCamara(flujo, borrador);
            })
            .catch(function () {
                seleccionarArchivo(borrador); // sin permiso o sin cámara: se usa la cámara del sistema
            });
    }

    function mostrarCamara(flujo, borrador) {
        var video = crearElemento("video", {
            class: "camera-video",
            autoplay: true,
            playsinline: true,
            muted: true,
        });

        video.muted = true;
        video.srcObject = flujo;

        var disparador = crearElemento("button", {
            type: "button",
            class: "shutter",
            "aria-label": "Capturar foto",
            onclick: function () {
                capturarFoto(video, borrador);
            },
        });
        var cancelar = crearElemento("button", {
            type: "button",
            class: "btn btn-light",
            text: "Cancelar",
            onclick: cerrarCamara,
        });
        var sistema = crearElemento("button", {
            type: "button",
            class: "btn btn-light",
            text: "Cámara del sistema",
            onclick: function () {
                cerrarCamara();
                seleccionarArchivo(borrador);
            },
        });

        camara.flujo = flujo;
        camara.superposicion = crearElemento(
            "div",
            { class: "camera", role: "dialog", "aria-label": "Cámara" },
            [
                video,
                crearElemento("div", { class: "camera-controls" }, [
                    cancelar,
                    disparador,
                    sistema,
                ]),
            ],
        );

        document.body.appendChild(camara.superposicion);

        var reproduccion = video.play();
        if (reproduccion && typeof reproduccion.catch === "function") {
            reproduccion.catch(sinAccion);
        }
    }

    function capturarFoto(video, borrador) {
        if (!video.videoWidth) {
            return;
        }

        dibujarImagen(
            video,
            video.videoWidth,
            video.videoHeight,
            function (imagenBinaria) {
                cerrarCamara();

                if (imagenBinaria) {
                    establecerFoto(borrador, imagenBinaria);
                } else {
                    falloFoto(
                        borrador,
                        "No se pudo capturar la foto. Inténtalo de nuevo.",
                    );
                }
            },
        );
    }

    function seleccionarArchivo(borrador) {
        var anterior = document.querySelectorAll(".file-probe");

        for (var i = 0; i < anterior.length; i++) {
            anterior[i].parentNode.removeChild(anterior[i]);
        }

        var entrada = crearElemento("input", {
            type: "file",
            accept: "image/*",
            capture: "environment",
            class: "file-probe",
            hidden: true,
        });

        entrada.addEventListener("change", function () {
            var archivo = entrada.files && entrada.files[0];

            if (entrada.parentNode) {
                entrada.parentNode.removeChild(entrada);
            }
            if (!archivo) {
                return;
            }

            var url = URL.createObjectURL(archivo);
            var imagen = new Image();

            imagen.onload = function () {
                URL.revokeObjectURL(url);
                dibujarImagen(
                    imagen,
                    imagen.naturalWidth,
                    imagen.naturalHeight,
                    function (imagenBinaria) {
                        if (imagenBinaria) {
                            establecerFoto(borrador, imagenBinaria);
                        } else {
                            falloFoto(
                                borrador,
                                "No se pudo leer la foto. Inténtalo de nuevo.",
                            );
                        }
                    },
                );
            };

            imagen.onerror = function () {
                URL.revokeObjectURL(url);
                falloFoto(
                    borrador,
                    "No se pudo leer la foto. Inténtalo de nuevo.",
                );
            };

            imagen.src = url;
        });

        document.body.appendChild(entrada);
        entrada.click();
    }

    /* ---------- Registrar la entrega ---------- */

    function registrarEntrega() {
        var encontrada = buscarParada(estadoAplicacion.paradaId);
        var borrador = estadoAplicacion.borrador;

        if (
            !encontrada ||
            !borrador ||
            borrador.guardando ||
            validar(encontrada.parada, borrador) !== ""
        ) {
            return;
        }

        var parada = encontrada.parada;
        var rechazado = totales(parada, borrador).rechazado;
        var ahora = new Date().toISOString();

        var entrega = {
            uuid: borrador.uuid,
            usuarioId: usuarioId,
            pedidoRutaId: parada.pedido_ruta_id,
            codigoParada: parada.codigo,
            nombreCliente: parada.cliente.nombre,
            lineas: parada.lineas.map(function (linea) {
                return {
                    detalle_id: linea.detalle_id,
                    entregado: borrador.lineas[linea.detalle_id],
                };
            }),
            motivo: rechazado > 0 ? borrador.motivo : null,
            notas: borrador.notas.trim() !== "" ? borrador.notas.trim() : null,
            gps: borrador.gps
                ? {
                      lat: borrador.gps.lat,
                      lng: borrador.gps.lng,
                      accuracy: borrador.gps.accuracy,
                  }
                : null,
            entregadoEn: ahora,
            capturadoEn: borrador.capturadoEn,
            foto: borrador.foto,
            estado: "pendiente",
            intentos: 0,
            error: null,
            creadaEn: ahora,
        };

        borrador.guardando = true;
        borrador.error = "";
        actualizarInterfazParada();

        almacen
            .agregarEntrega(entrega)
            .then(function () {
                descartarBorrador(parada.pedido_ruta_id);

                return actualizarCola();
            })
            .then(function () {
                registrarSincronizacionFondo();
                mostrarAviso(
                    estadoAplicacion.conectado
                        ? "Entrega guardada. Enviando…"
                        : "Sin conexión: la entrega quedó guardada en el teléfono y se enviará sola cuando haya señal.",
                );
                salirParada();

                return sincronizarAhora("auto");
            })
            .catch(function (error) {
                borrador.guardando = false;
                borrador.error = esFaltaEspacio(error)
                    ? "No hay espacio en el teléfono para guardar la foto. Libera espacio e inténtalo de nuevo."
                    : "No se pudo guardar la entrega en el teléfono. Inténtalo de nuevo.";

                if (
                    estadoAplicacion.vista === "parada" &&
                    estadoAplicacion.borrador === borrador
                ) {
                    actualizarInterfazParada();
                }
            });
    }

    /* ---------- Navegación ---------- */

    function abrirParada(pedidoRutaId) {
        var encontrada = buscarParada(pedidoRutaId);

        if (!encontrada) {
            return;
        }

        estadoAplicacion.vista = "parada";
        estadoAplicacion.paradaId = pedidoRutaId;
        estadoAplicacion.borrador = null;

        if (
            !entregaEnCola(pedidoRutaId) &&
            encontrada.parada.estado_entrega === "pendiente"
        ) {
            asegurarBorrador(encontrada.parada);
        }

        history.pushState({ parada: pedidoRutaId }, "");
        mostrar();
        window.scrollTo(0, 0);
    }

    function salirParada() {
        var teniaEntrega = history.state && history.state.parada;

        estadoAplicacion.vista = "inicio";
        estadoAplicacion.paradaId = null;
        estadoAplicacion.borrador = null;
        mostrar();
        window.scrollTo(0, 0);

        if (teniaEntrega) {
            history.back();
        }
    }

    function cerrarSesion() {
        if (!estadoAplicacion.conectado) {
            mostrarAviso("Necesitas conexión para cerrar sesión.");
            return;
        }

        var pendientes = contarPendientes();

        if (
            pendientes > 0 &&
            !window.confirm(
                "Tienes " +
                    pluralizar(
                        pendientes,
                        "entrega guardada sin enviar",
                        "entregas guardadas sin enviar",
                    ) +
                    ". Seguirán en el teléfono y se enviarán cuando vuelvas a entrar con tu usuario. ¿Cerrar sesión?",
            )
        ) {
            return;
        }

        var formulario = document.getElementById("logout-form");

        // Se renueva el token de seguridad: la pantalla pudo abrirse desde la copia guardada.
        fetch(urls.sesion, {
            headers: { Accept: "application/json" },
            credentials: "same-origin",
            cache: "no-store",
        })
            .then(function (respuesta) {
                if (respuesta.status === 401) {
                    return { sesionVencida: true };
                }

                return respuesta.ok ? respuesta.json() : null;
            })
            .catch(function () {
                return null;
            })
            .then(function (datos) {
                if (datos && datos.sesionVencida) {
                    window.location.href = urls.ingreso;
                    return null;
                }

                if (datos && datos.csrf && formulario.elements._token) {
                    formulario.elements._token.value = datos.csrf;
                }

                // La hoja de ruta guardada es de este chofer: no debe verla quien use el teléfono después.
                return almacen
                    .eliminar("snapshot:" + usuarioId)
                    .catch(sinAccion)
                    .then(function () {
                        if (
                            "serviceWorker" in navigator &&
                            navigator.serviceWorker.controller
                        ) {
                            navigator.serviceWorker.controller.postMessage({
                                type: "logout",
                            });
                        }

                        formulario.submit();
                    });
            });
    }

    /* ---------- Pantallas ---------- */

    function aviso(tipoFallo, texto, boton) {
        var nodo = crearElemento(
            "div",
            {
                class: "banner is-" + tipoFallo,
                role: tipoFallo === "error" ? "alert" : "status",
            },
            [crearElemento("p", { text: texto })],
        );

        if (boton) {
            nodo.appendChild(boton);
        }

        return nodo;
    }

    function cabecera(titulo, alVolver) {
        var botonSalir = crearElemento(
            "button",
            {
                type: "button",
                class: "icon-btn",
                "aria-label": "Cerrar sesión",
                onclick: cerrarSesion,
            },
            [icono("logout")],
        );

        var actualizar = crearElemento(
            "button",
            {
                type: "button",
                class: "icon-btn",
                "aria-label": "Actualizar la hoja de ruta",
                onclick: function () {
                    sincronizarAhora("user")
                        .then(function () {
                            return cargarRuta(false);
                        })
                        .then(function () {
                            if (
                                !estadoAplicacion.sesionVencida &&
                                !estadoAplicacion.desdeCache
                            ) {
                                mostrarAviso("Hoja de ruta actualizada.");
                            }
                        });
                },
            },
            [icono("refresh")],
        );

        return crearElemento("header", { class: "topbar" }, [
            alVolver
                ? crearElemento(
                      "button",
                      {
                          type: "button",
                          class: "icon-btn",
                          "aria-label": "Volver a la ruta",
                          onclick: alVolver,
                      },
                      [icono("back")],
                  )
                : null,
            crearElemento("div", { class: "topbar-title" }, [
                crearElemento("h1", { text: titulo }),
                alVolver ? null : crearElemento("p", { text: nombreUsuario }),
            ]),
            crearElemento("div", { class: "topbar-actions" }, [
                crearElemento("span", { class: "net-chip" }),
                alVolver ? null : actualizar,
                alVolver ? null : botonSalir,
            ]),
        ]);
    }

    function botonParada(parada, indice, esSiguiente) {
        var informacion = ENTREGA[estadoEfectivo(parada)] || ENTREGA.pendiente;

        return crearElemento("li", null, [
            crearElemento(
                "button",
                {
                    type: "button",
                    class: "stop-btn" + (esSiguiente ? " is-next" : ""),
                    onclick: function () {
                        abrirParada(parada.pedido_ruta_id);
                    },
                },
                [
                    crearElemento("span", {
                        class: "stop-num",
                        text: String(indice + 1),
                    }),
                    crearElemento("span", { class: "stop-main" }, [
                        crearElemento("span", {
                            class: "stop-name",
                            text: parada.cliente.nombre,
                        }),
                        crearElemento("span", {
                            class: "stop-addr",
                            text: parada.cliente.direccion || parada.codigo,
                        }),
                    ]),
                    crearElemento("span", { class: "stop-side" }, [
                        esSiguiente
                            ? crearElemento("span", {
                                  class: "next-flag",
                              })
                            : null,
                        crearElemento("span", {
                            class: "badge tone-" + informacion.tono,
                            text: informacion.etiqueta,
                        }),
                    ]),
                    icono("chevron"),
                ],
            ),
        ]);
    }

    function tarjetaRuta(ruta) {
        var terminado = ruta.paradas.filter(function (parada) {
            return !requiereAtencion(estadoEfectivo(parada));
        }).length;
        var porcentaje = ruta.paradas.length
            ? Math.round((terminado / ruta.paradas.length) * 100)
            : 0;
        var siguienteId = null;

        for (var i = 0; i < ruta.paradas.length; i++) {
            if (requiereAtencion(estadoEfectivo(ruta.paradas[i]))) {
                siguienteId = ruta.paradas[i].pedido_ruta_id;
                break;
            }
        }

        var lista = crearElemento("ol", { class: "stops" });

        ruta.paradas.forEach(function (parada, indice) {
            lista.appendChild(
                botonParada(
                    parada,
                    indice,
                    parada.pedido_ruta_id === siguienteId,
                ),
            );
        });

        return crearElemento("section", { class: "card" }, [
            crearElemento("div", { class: "route-head" }, [
                crearElemento("div", null, [
                    crearElemento("h2", { text: ruta.codigo }),
                ]),
                crearElemento("span", {
                    class:
                        "badge tone-" +
                        (ruta.estado === "completada" ? "green" : "gray"),
                    text: ESTADOS_RUTA[ruta.estado] || ruta.estado,
                }),
            ]),
            crearElemento("p", {
                class: "muted small",
                text:
                    "Camión " +
                    (ruta.camion || "—") +
                    " · " +
                    terminado +
                    " de " +
                    pluralizar(ruta.paradas.length, "parada", "paradas") +
                    " atendidas",
            }),
            crearElemento(
                "div",
                {
                    class: "progress",
                    role: "progressbar",
                    "aria-valuemin": "0",
                    "aria-valuemax": "100",
                    "aria-valuenow": String(porcentaje),
                },
                [crearElemento("span", { style: "width:" + porcentaje + "%" })],
            ),
            lista,
        ]);
    }

    function avisosInicio(cuerpo) {
        if (estadoAplicacion.aviso) {
            cuerpo.appendChild(aviso("ok", estadoAplicacion.aviso));
        }

        if (estadoAplicacion.almacenamiento === "memory") {
            cuerpo.appendChild(
                aviso(
                    "warn",
                    "Este navegador no permite guardar datos en el teléfono: las entregas sin enviar se perderían si cierras la aplicación. Espera a que se envíen.",
                ),
            );
        }

        if (estadoAplicacion.desdeCache && estadoAplicacion.datos) {
            var textoHoy = new Date().toLocaleDateString("es-PE");
            var textoGuardado = estadoAplicacion.datosEn
                ? new Date(estadoAplicacion.datosEn).toLocaleDateString("es-PE")
                : "";

            cuerpo.appendChild(
                aviso(
                    textoGuardado !== textoHoy ? "warn" : "info",
                    "No se pudo actualizar. Se muestra la hoja de ruta guardada el " +
                        formatearFecha(estadoAplicacion.datosEn) +
                        ".",
                ),
            );
        }

        var pendientes = contarPendientes();

        if (pendientes > 0) {
            var botonEnviar = estadoAplicacion.sincronizando
                ? null
                : crearElemento("button", {
                      type: "button",
                      class: "btn btn-light",
                      text: "Enviar ahora",
                      onclick: function () {
                          sincronizarAhora("user");
                      },
                  });

            cuerpo.appendChild(
                aviso(
                    "warn",
                    pluralizar(
                        pendientes,
                        "entrega guardada sin enviar",
                        "entregas guardadas sin enviar",
                    ) +
                        (estadoAplicacion.sincronizando
                            ? " · Enviando…"
                            : estadoAplicacion.conectado
                              ? ""
                              : " · Se enviarán solas cuando haya señal."),
                    botonEnviar,
                ),
            );
        }

        var fallidas = contarFallidas();

        if (fallidas > 0) {
            cuerpo.appendChild(
                aviso(
                    "error",
                    pluralizar(
                        fallidas,
                        "entrega no se pudo registrar",
                        "entregas no se pudieron registrar",
                    ) + ". Abre la parada marcada para ver el motivo.",
                ),
            );
        }
    }

    function mostrarInicio() {
        var cuerpo = crearElemento("main", { class: "content" });

        avisosInicio(cuerpo);

        if (estadoAplicacion.error) {
            cuerpo.appendChild(aviso("error", estadoAplicacion.error));
            cuerpo.appendChild(
                crearElemento("button", {
                    type: "button",
                    class: "btn btn-primary btn-block",
                    text: "Reintentar",
                    onclick: function () {
                        cargarRuta(false);
                    },
                }),
            );
        } else if (estadoAplicacion.cargando && !estadoAplicacion.datos) {
            cuerpo.appendChild(
                crearElemento("p", {
                    class: "boot",
                    text: "Cargando tu ruta…",
                }),
            );
        } else if (
            estadoAplicacion.datos &&
            !estadoAplicacion.datos.rutas.length
        ) {
            cuerpo.appendChild(
                crearElemento("section", { class: "card" }, [
                    crearElemento("h2", {
                        class: "section-title",
                        text: "No tienes una ruta para hoy",
                    }),
                    crearElemento("p", {
                        class: "muted",
                        text: "Cuando el Encargado te asigne una ruta, aparecerá aquí.",
                    }),
                ]),
            );
        } else if (estadoAplicacion.datos) {
            estadoAplicacion.datos.rutas.forEach(function (ruta) {
                cuerpo.appendChild(tarjetaRuta(ruta));
            });
        }

        return crearElemento("div", { class: "screen" }, [
            cabecera("Mi ruta", null),
            cuerpo,
        ]);
    }

    function filaLinea(borrador, linea) {
        var entrada = crearElemento("input", {
            type: "number",
            inputmode: "numeric",
            min: "0",
            max: String(linea.comprometido),
            value: String(borrador.lineas[linea.detalle_id]),
            class: "qty-input",
            "aria-label": "Cantidad entregada de " + linea.nombre,
        });

        function establecer(valor) {
            var numero = limitar(valor, linea.comprometido);

            borrador.lineas[linea.detalle_id] = numero;
            entrada.value = String(numero);
            actualizarInterfazParada();
        }

        entrada.addEventListener("input", function () {
            var original = parseInt(entrada.value, 10);
            var numero = limitar(original, linea.comprometido);

            if (!isNaN(original) && original !== numero) {
                entrada.value = String(numero);
            }

            borrador.lineas[linea.detalle_id] = numero;
            actualizarInterfazParada();
        });

        entrada.addEventListener("change", function () {
            entrada.value = String(borrador.lineas[linea.detalle_id]);
        });

        var fila = crearElemento("div", { class: "line-card" }, [
            crearElemento("p", { class: "line-name", text: linea.nombre }),
            crearElemento("div", { class: "stepper" }, [
                crearElemento("button", {
                    type: "button",
                    class: "step-btn",
                    "aria-label": "Una unidad menos",
                    text: "−",
                    onclick: function () {
                        establecer(borrador.lineas[linea.detalle_id] - 1);
                    },
                }),
                entrada,
                crearElemento("button", {
                    type: "button",
                    class: "step-btn",
                    "aria-label": "Una unidad más",
                    text: "+",
                    onclick: function () {
                        establecer(borrador.lineas[linea.detalle_id] + 1);
                    },
                }),
                crearElemento("button", {
                    type: "button",
                    class: "quick-btn",
                    text: "Nada",
                    onclick: function () {
                        establecer(0);
                    },
                }),
                crearElemento("button", {
                    type: "button",
                    class: "quick-btn",
                    text: "Todo",
                    onclick: function () {
                        establecer(linea.comprometido);
                    },
                }),
            ]),
        ]);

        interfaz.filas[linea.detalle_id] = fila;

        return fila;
    }

    function tarjetaCliente(parada) {
        var cliente = parada.cliente;
        var tarjeta = crearElemento("section", { class: "card" }, [
            crearElemento("h2", {
                class: "section-title",
                text: cliente.nombre,
            }),
            cliente.direccion
                ? crearElemento("p", {
                      class: "muted",
                      text: cliente.direccion,
                  })
                : null,
        ]);

        var acciones = crearElemento("div", { class: "actions" });
        var telefono = cliente.telefono
            ? String(cliente.telefono).replace(/[^\d+]/g, "")
            : "";
        var mapas = urlMapa(cliente);

        if (telefono) {
            acciones.appendChild(
                crearElemento(
                    "a",
                    { class: "btn btn-light", href: "tel:" + telefono },
                    [icono("phone"), "Llamar"],
                ),
            );
        }
        if (mapas) {
            acciones.appendChild(
                crearElemento(
                    "a",
                    {
                        class: "btn btn-light",
                        href: mapas,
                        target: "_blank",
                        rel: "noopener",
                    },
                    [icono("pin"), "Cómo llegar"],
                ),
            );
        }
        if (acciones.childNodes.length) {
            tarjeta.appendChild(acciones);
        }

        return tarjeta;
    }

    function formularioEntrega(parada, borrador) {
        var formulario = crearElemento("div", { class: "stack" });

        var tarjetaLineas = crearElemento("section", { class: "card" }, [
            crearElemento("h2", {
                class: "section-title",
                text: "Productos entregados",
            }),
        ]);

        parada.lineas.forEach(function (linea) {
            tarjetaLineas.appendChild(filaLinea(borrador, linea));
        });

        interfaz.resumen = crearElemento("p", { class: "summary" });
        tarjetaLineas.appendChild(interfaz.resumen);
        formulario.appendChild(tarjetaLineas);

        // Motivo (solo si se bajó alguna cantidad) y notas
        interfaz.contenedorMotivo = crearElemento("div", { class: "field" });
        interfaz.contenedorMotivo.appendChild(
            crearElemento("p", {
                class: "label",
                id: "reason-label",
                text: "Motivo del rechazo",
            }),
        );

        interfaz.indicadores = crearElemento("div", {
            class: "chips",
            role: "radiogroup",
            "aria-labelledby": "reason-label",
        });

        estadoAplicacion.datos.motivos.forEach(function (motivo) {
            interfaz.indicadores.appendChild(
                crearElemento("button", {
                    type: "button",
                    class: "chip-btn",
                    role: "radio",
                    "data-code": motivo.codigo,
                    text: motivo.etiqueta,
                    onclick: function () {
                        borrador.motivo = motivo.codigo;
                        actualizarInterfazParada();
                    },
                }),
            );
        });

        interfaz.contenedorMotivo.appendChild(interfaz.indicadores);

        interfaz.etiquetaNotas = crearElemento("label", {
            for: "notes",
            class: "label",
            text: "Notas (opcional)",
        });

        var notas = crearElemento("textarea", {
            id: "notes",
            class: "input",
            rows: "3",
            maxlength: "500",
        });
        notas.value = borrador.notas;
        notas.addEventListener("input", function () {
            borrador.notas = notas.value;
            actualizarInterfazParada();
        });

        formulario.appendChild(
            crearElemento("section", { class: "card stack" }, [
                interfaz.contenedorMotivo,
                crearElemento("div", { class: "field" }, [
                    interfaz.etiquetaNotas,
                    notas,
                ]),
            ]),
        );

        // Foto de la guía y ubicación
        interfaz.contenedorFoto = crearElemento("div", { class: "photo-box" });
        interfaz.gps = crearElemento("p", { class: "gps" });

        formulario.appendChild(
            crearElemento("section", { class: "card" }, [
                crearElemento("h2", {
                    class: "section-title",
                    text: "Guía firmada o sellada",
                }),
                interfaz.contenedorFoto,
                interfaz.gps,
            ]),
        );

        // Registrar
        interfaz.error = crearElemento("div", {
            class: "banner is-error",
            role: "alert",
            hidden: true,
        });
        interfaz.ayuda = crearElemento("p", { class: "hint" });
        interfaz.botonGuardar = crearElemento("button", {
            type: "button",
            class: "btn btn-primary btn-block btn-lg",
            onclick: registrarEntrega,
        });

        formulario.appendChild(
            crearElemento("div", { class: "submit-area" }, [
                interfaz.error,
                interfaz.botonGuardar,
                interfaz.ayuda,
            ]),
        );

        return formulario;
    }

    function tarjetaResultado(parada) {
        var informacion = ENTREGA[parada.estado_entrega] || ENTREGA.pendiente;
        var resultado = parada.resultado;
        var tarjeta = crearElemento("section", { class: "card" }, [
            crearElemento("div", { class: "route-head" }, [
                crearElemento("h2", {
                    class: "section-title",
                    text: "Resultado de la entrega",
                }),
                crearElemento("span", {
                    class: "badge tone-" + informacion.tono,
                    text: informacion.etiqueta,
                }),
            ]),
        ]);

        if (resultado && resultado.en) {
            tarjeta.appendChild(
                crearElemento("p", {
                    class: "muted small",
                    text: "Registrada el " + formatearFecha(resultado.en),
                }),
            );
        }
        if (resultado && resultado.motivo) {
            tarjeta.appendChild(
                crearElemento("p", {
                    class: "small",
                    text: "Motivo: " + resultado.motivo,
                }),
            );
        }

        parada.lineas.forEach(function (linea) {
            var resultadoLinea = null;

            if (resultado) {
                resultado.lineas.forEach(function (entrega) {
                    if (entrega.detalle_id === linea.detalle_id) {
                        resultadoLinea = entrega;
                    }
                });
            }

            tarjeta.appendChild(
                crearElemento("div", { class: "result-line" }, [
                    crearElemento("span", { text: linea.nombre }),
                    crearElemento("span", {
                        class: "muted",
                        text: resultadoLinea
                            ? "Entregado " +
                              resultadoLinea.entregado +
                              (resultadoLinea.rechazado
                                  ? " · Rechazado " + resultadoLinea.rechazado
                                  : "")
                            : "Comprometido " + linea.comprometido,
                    }),
                ]),
            );
        });

        return tarjeta;
    }

    function tarjetaEntregaGuardada(parada, entrega) {
        var informacion = ENTREGA.en_cola;

        if (entrega.estado === "fallida") {
            informacion = ENTREGA.fallida;
        } else if (entrega.estado === "enviada") {
            informacion =
                ENTREGA[
                    entrega.resultadoServidor &&
                        entrega.resultadoServidor.estado_entrega
                ] || ENTREGA.entregado;
        }

        var tarjeta = crearElemento("section", { class: "card" }, [
            crearElemento("div", { class: "route-head" }, [
                crearElemento("h2", {
                    class: "section-title",
                    text:
                        entrega.estado === "enviada"
                            ? "Entrega registrada"
                            : "Entrega guardada en el teléfono",
                }),
                crearElemento("span", {
                    class: "badge tone-" + informacion.tono,
                    text: informacion.etiqueta,
                }),
            ]),
            crearElemento("p", {
                class: "muted small",
                text: "Hecha el " + formatearFecha(entrega.entregadoEn),
            }),
        ]);

        if (entrega.motivo) {
            tarjeta.appendChild(
                crearElemento("p", {
                    class: "small",
                    text: "Motivo: " + etiquetaMotivo(entrega.motivo),
                }),
            );
        }

        parada.lineas.forEach(function (linea) {
            var entregado = null;

            entrega.lineas.forEach(function (detalle) {
                if (detalle.detalle_id === linea.detalle_id) {
                    entregado = detalle.entregado;
                }
            });

            tarjeta.appendChild(
                crearElemento("div", { class: "result-line" }, [
                    crearElemento("span", { text: linea.nombre }),
                    crearElemento("span", {
                        class: "muted",
                        text:
                            entregado === null
                                ? "Comprometido " + linea.comprometido
                                : "Entregado " +
                                  entregado +
                                  (linea.comprometido - entregado > 0
                                      ? " · Rechazado " +
                                        (linea.comprometido - entregado)
                                      : ""),
                    }),
                ]),
            );
        });

        if (entrega.estado === "pendiente") {
            tarjeta.appendChild(
                crearElemento("div", { class: "banner is-warn" }, [
                    crearElemento("p", {
                        text: estadoAplicacion.sincronizando
                            ? "Enviando la entrega…"
                            : "La entrega y su foto están guardadas en el teléfono. Se enviarán solas cuando haya señal.",
                    }),
                ]),
            );

            if (!estadoAplicacion.sincronizando) {
                tarjeta.appendChild(
                    crearElemento("div", { class: "actions" }, [
                        crearElemento("button", {
                            type: "button",
                            class: "btn btn-primary",
                            text: "Enviar ahora",
                            onclick: function () {
                                sincronizarAhora("user");
                            },
                        }),
                    ]),
                );
            }
        }

        if (entrega.estado === "fallida") {
            tarjeta.appendChild(
                aviso(
                    "error",
                    entrega.error || "El servidor no aceptó esta entrega.",
                ),
            );
            tarjeta.appendChild(
                crearElemento("div", { class: "actions" }, [
                    crearElemento("button", {
                        type: "button",
                        class: "btn btn-light",
                        text: "Reintentar",
                        onclick: function () {
                            almacen
                                .actualizarEntrega(entrega.uuid, {
                                    estado: "pendiente",
                                    error: null,
                                })
                                .then(actualizarCola)
                                .then(function () {
                                    actualizarVista();

                                    return sincronizarAhora("user");
                                });
                        },
                    }),
                    crearElemento("button", {
                        type: "button",
                        class: "btn btn-danger",
                        text: "Descartar y registrar de nuevo",
                        onclick: function () {
                            if (
                                !window.confirm(
                                    "Se descartará esta entrega guardada (con su foto). Después podrás registrarla otra vez. ¿Continuar?",
                                )
                            ) {
                                return;
                            }

                            almacen
                                .quitarEntrega(entrega.uuid)
                                .then(actualizarCola)
                                .then(function () {
                                    var encontrada = buscarParada(
                                        parada.pedido_ruta_id,
                                    );

                                    if (
                                        encontrada &&
                                        encontrada.parada.estado_entrega ===
                                            "pendiente"
                                    ) {
                                        asegurarBorrador(encontrada.parada);
                                    }

                                    mostrar();
                                });
                        },
                    }),
                ]),
            );
        }

        return tarjeta;
    }

    function mostrarParada() {
        var encontrada = buscarParada(estadoAplicacion.paradaId);

        if (!encontrada) {
            estadoAplicacion.vista = "inicio";
            return mostrarInicio();
        }

        var parada = encontrada.parada;
        var entrega = entregaEnCola(parada.pedido_ruta_id);
        var cuerpo = crearElemento("main", { class: "content" });

        cuerpo.appendChild(tarjetaCliente(parada));

        if (entrega) {
            cuerpo.appendChild(tarjetaEntregaGuardada(parada, entrega));
        } else if (
            parada.estado_entrega === "pendiente" &&
            estadoAplicacion.borrador
        ) {
            cuerpo.appendChild(
                formularioEntrega(parada, estadoAplicacion.borrador),
            );
        } else {
            cuerpo.appendChild(tarjetaResultado(parada));
        }

        return crearElemento("div", { class: "screen" }, [
            cabecera(parada.codigo, function () {
                salirParada();
            }),
            cuerpo,
        ]);
    }

    function mostrarSesionVencida() {
        var pendientes = contarPendientes();

        return crearElemento("div", { class: "screen center" }, [
            crearElemento("h1", { text: "Tu sesión venció" }),
            crearElemento("p", {
                class: "muted",
                text:
                    pendientes > 0
                        ? "Inicia sesión de nuevo. Tus " +
                          pluralizar(
                              pendientes,
                              "entrega guardada",
                              "entregas guardadas",
                          ) +
                          " en el teléfono se enviarán cuando vuelvas a entrar."
                        : "Inicia sesión de nuevo para ver tu ruta. Las entregas que ya enviaste quedaron registradas.",
            }),
            crearElemento("a", {
                class: "btn btn-primary",
                href: urls.ingreso,
                text: "Iniciar sesión",
            }),
        ]);
    }

    function mostrar() {
        interfaz = { filas: {} };
        limpiar(raiz);

        var pantalla;

        if (estadoAplicacion.sesionVencida) {
            pantalla = mostrarSesionVencida();
        } else if (estadoAplicacion.vista === "parada") {
            pantalla = mostrarParada();
        } else {
            pantalla = mostrarInicio();
        }

        raiz.appendChild(pantalla);
        actualizarConexion();

        if (
            estadoAplicacion.vista === "parada" &&
            estadoAplicacion.borrador &&
            !estadoAplicacion.sesionVencida
        ) {
            actualizarInterfazParada();
        }
    }

    /* ---------- Actualización parcial del detalle ---------- */

    function actualizarVistaFoto() {
        var borrador = estadoAplicacion.borrador;

        if (!interfaz.contenedorFoto || !borrador) {
            return;
        }

        var clave = borrador.urlFoto || "none";

        if (interfaz.contenedorFoto.getAttribute("data-key") === clave) {
            return;
        }

        interfaz.contenedorFoto.setAttribute("data-key", clave);
        limpiar(interfaz.contenedorFoto);

        if (borrador.foto) {
            interfaz.contenedorFoto.appendChild(
                crearElemento("img", {
                    class: "photo-preview",
                    src: borrador.urlFoto,
                    alt: "Foto de la guía de remisión",
                }),
            );
            interfaz.contenedorFoto.appendChild(
                crearElemento(
                    "button",
                    {
                        type: "button",
                        class: "btn btn-light btn-block",
                        onclick: function () {
                            iniciarCaptura(borrador);
                        },
                    },
                    [icono("camera"), "Repetir foto"],
                ),
            );
        } else {
            interfaz.contenedorFoto.appendChild(
                crearElemento(
                    "button",
                    {
                        type: "button",
                        class: "btn btn-camera btn-block btn-lg",
                        onclick: function () {
                            iniciarCaptura(borrador);
                        },
                    },
                    [icono("camera"), "Tomar foto de la guía"],
                ),
            );
        }
    }

    function actualizarInterfazParada() {
        var encontrada = buscarParada(estadoAplicacion.paradaId);
        var borrador = estadoAplicacion.borrador;

        if (!encontrada || !borrador || !interfaz.botonGuardar) {
            return;
        }

        var parada = encontrada.parada;
        var totalesEntrega = totales(parada, borrador);

        parada.lineas.forEach(function (linea) {
            var fila = interfaz.filas[linea.detalle_id];

            if (fila) {
                fila.classList.toggle(
                    "is-reduced",
                    borrador.lineas[linea.detalle_id] < linea.comprometido,
                );
            }
        });

        interfaz.resumen.textContent =
            "Entregas: " +
            totalesEntrega.entregado +
            " de " +
            pluralizar(totalesEntrega.comprometido, "unidad", "unidades") +
            (totalesEntrega.rechazado > 0
                ? " · Rechazadas: " + totalesEntrega.rechazado
                : "");

        interfaz.contenedorMotivo.hidden = totalesEntrega.rechazado === 0;

        for (var i = 0; i < interfaz.indicadores.children.length; i++) {
            var indicador = interfaz.indicadores.children[i];
            var seleccionado =
                indicador.getAttribute("data-code") === borrador.motivo;

            indicador.classList.toggle("is-selected", seleccionado);
            indicador.setAttribute(
                "aria-checked",
                seleccionado ? "true" : "false",
            );
        }

        interfaz.etiquetaNotas.textContent =
            totalesEntrega.rechazado > 0 && borrador.motivo === "otro"
                ? "Describe el motivo (obligatorio)"
                : "Notas (opcional)";

        actualizarVistaFoto();
        actualizarIndicadorGps();

        var problema = validar(parada, borrador);

        interfaz.botonGuardar.disabled = borrador.guardando || problema !== "";
        interfaz.botonGuardar.textContent = borrador.guardando
            ? "Guardando…"
            : etiquetaEnvio(totalesEntrega);
        interfaz.ayuda.textContent = borrador.guardando
            ? "Guardando la entrega en el teléfono…"
            : problema ||
              (estadoAplicacion.conectado
                  ? "Todo listo para registrar."
                  : "Sin conexión: se guardará en el teléfono y se enviará sola.");
        interfaz.ayuda.className =
            "hint" + (problema && !borrador.guardando ? " is-warning" : "");

        interfaz.error.hidden = !borrador.error;
        interfaz.error.textContent = borrador.error;
    }

    function actualizarConexion() {
        var indicadores = document.querySelectorAll(".net-chip");

        for (var i = 0; i < indicadores.length; i++) {
            indicadores[i].textContent = estadoAplicacion.conectado
                ? "En línea"
                : "Sin conexión";
            indicadores[i].className =
                "net-chip" + (estadoAplicacion.conectado ? "" : " is-offline");
        }
    }

    /* ---------- Service worker ---------- */

    function precargarInterfaz(registro) {
        var trabajador = registro.active;

        if (!trabajador) {
            return;
        }

        var recursos = [];
        var nodos = document.querySelectorAll(
            'link[rel="stylesheet"][href], script[src]',
        );

        for (var i = 0; i < nodos.length; i++) {
            var enlace = nodos[i].href || nodos[i].src;

            if (enlace) {
                recursos.push(enlace);
            }
        }

        trabajador.postMessage({
            type: "precache",
            urls: recursos,
            shell: true,
        });
    }

    function registrarTrabajadorServicio() {
        if (!("serviceWorker" in navigator) || !urls.sw) {
            return;
        }

        function iniciar() {
            navigator.serviceWorker
                .register(urls.sw, {
                    scope: urls.alcanceSw || undefined,
                    updateViaCache: "none",
                })
                .then(function () {
                    return navigator.serviceWorker.ready;
                })
                .then(precargarInterfaz)
                .catch(sinAccion);
        }

        navigator.serviceWorker.addEventListener(
            "controllerchange",
            function () {
                navigator.serviceWorker.ready
                    .then(precargarInterfaz)
                    .catch(sinAccion);
            },
        );

        if (document.readyState === "complete") {
            iniciar();
        } else {
            window.addEventListener("load", iniciar);
        }

        // El service worker avisa cuando envió entregas en segundo plano.
        navigator.serviceWorker.addEventListener("message", function (evento) {
            if (evento.data && evento.data.type === "synced") {
                actualizarCola()
                    .then(function () {
                        return cargarRuta(true);
                    })
                    .then(depurarEnviadas)
                    .then(actualizarVista);
            }
        });
    }

    /* ---------- Eventos del navegador ---------- */

    window.addEventListener("popstate", function () {
        cerrarCamara();

        if (estadoAplicacion.vista === "parada") {
            estadoAplicacion.vista = "inicio";
            estadoAplicacion.paradaId = null;
            estadoAplicacion.borrador = null;
            mostrar();
        }
    });

    window.addEventListener("online", function () {
        establecerConexion(true);

        if (
            estadoAplicacion.vista === "inicio" &&
            !estadoAplicacion.sesionVencida
        ) {
            cargarRuta(true);
        }

        programarSincronizacion(500);
    });

    window.addEventListener("offline", function () {
        establecerConexion(false);
    });

    document.addEventListener("visibilitychange", function () {
        if (document.hidden || estadoAplicacion.sesionVencida) {
            return;
        }

        if (estadoAplicacion.vista === "inicio" && !estadoAplicacion.cargando) {
            cargarRuta(true);
        }

        programarSincronizacion(500);
    });

    // Reintento periódico mientras haya entregas sin enviar.
    window.setInterval(function () {
        if (
            !document.hidden &&
            !estadoAplicacion.sincronizando &&
            contarPendientes() > 0
        ) {
            sincronizarAhora("auto");
        }
    }, INTERVALO_SINCRONIZACION_MS);

    /* ---------- Inicio ---------- */

    function iniciarAplicacion() {
        registrarTrabajadorServicio();

        Promise.all([
            almacen.guardar("meta:user", {
                id: usuarioId,
                nombre: nombreUsuario,
            }),
            almacen.guardar("config", {
                sesion: urls.sesion,
                entregas: urls.entregas,
                ruta: urls.ruta,
            }),
        ])
            .catch(sinAccion)
            .then(function () {
                almacen.solicitarPersistencia();

                return almacen
                    .modo()
                    .then(function (modo) {
                        estadoAplicacion.almacenamiento = modo;
                    })
                    .catch(sinAccion);
            })
            .then(function () {
                return Promise.all([cargarCopiaRuta(), actualizarCola()]);
            })
            .then(function (resultados) {
                var copiaRuta = resultados[0];

                // La hoja de ruta guardada se muestra al instante; se actualiza en cuanto responda el servidor.
                if (copiaRuta && copiaRuta.datos) {
                    estadoAplicacion.datos = copiaRuta.datos;
                    estadoAplicacion.datosEn = copiaRuta.guardadaEn;
                    estadoAplicacion.desdeCache = true;
                    estadoAplicacion.cargando = false;
                    mostrar();
                }

                return cargarRuta(estadoAplicacion.datos !== null);
            })
            .then(function () {
                return depurarEnviadas();
            })
            .then(function () {
                actualizarVista();
                programarSincronizacion(300);
            });
    }

    iniciarAplicacion();
})();
