/**
 * Resumen: Controlador de la vista de índice de disputas (Mediaciones).
 * Este archivo gestiona la lógica del dashboard de mediaciones, incluyendo la carga
 * paginada por estados, la renderización de la lista de casos, la línea de tiempo
 * de progreso, el visor de medios (imágenes/PDF) y el chat específico de la mediación.
 * El visor conserva la posición del historial al cerrarse o usar el botón Atrás.
 * Reconoce los pasos guardados en español y muestra el historial privado del participante.
 * El chat presenta contenido privado autorizado y permite responder solicitudes vigentes.
 * La presentación reutiliza el encabezado y la navegación del área de usuario.
 */
import {
    todosSvg,
    abiertosSvg,
    enRevisionSvg,
    esperandoRespuestaSvg,
    resueltosSvg,
    cerradosSvg
} from '../../../general/iconos';
import '../../inbox/informacionAdicional';
import { agregarBarraMovilUsuario, agregarEncabezadoArea } from '../../../general/navegacionUsuario';

(function($) {
    "use strict";

    const containerId = '#indexDisputas';
    let mediacionesCargadas = [];
    let mediacionSeleccionadaId = null;
    let observadorEnfoque = null;
    let visorMediosActivo = false;

    // Estado para el visor de medios
    let currentZoom = 1;
    const zoomStep = 0.2;
    const maxZoom = 4;
    const minZoom = 0.5;

    // Estado para arrastrar (Panning) en escritorio
    let isDragging = false;
    let startX, startY, scrollLeft, scrollTop;

    /**
     * Obtiene la URL completa para una imagen.
     */
    const getFullUrl = (path) => {
        if (!path) return (typeof APP_URL !== 'undefined' ? APP_URL : '') + '/public/img/unnamed.png';
        if (path.startsWith('http')) return path;
        
        let baseUrl = typeof APP_URL !== 'undefined' ? APP_URL : '';
        if (baseUrl.endsWith('/')) {
            baseUrl = baseUrl.slice(0, -1);
        }
        
        // Eliminar slash inicial si existe para evitar doble slash al unir con baseUrl
        const cleanPath = path.startsWith('/') ? path.substring(1) : path;
        return `${baseUrl}/${cleanPath}`;
    };

    /**
     * Detecta si una URL corresponde a un PDF (Incluso con Query Strings).
     */
    const esArchivoPDF = (url) => {
        if (!url) return false;
        try {
            const cleanUrl = url.split('?')[0].split('#')[0];
            return cleanUrl.toLowerCase().endsWith('.pdf');
        } catch (e) {
            return false;
        }
    };

    /**
     * Formatea el texto del estatus: Inicial mayúscula, resto minúscula.
     */
    const formatStatusText = (text) => {
        if (!text) return '';
        return text.charAt(0).toUpperCase() + text.slice(1).toLowerCase();
    };

    /**
     * Devuelve la clase de color adecuada para el badge según el estatus.
     */
    const getStatusBadgeClass = (status) => {
        const s = status.toLowerCase();
        if (s.includes('abiert')) return 'bg-orange text-white';
        if (s.includes('revis')) return 'bg-info text-white';
        if (s.includes('espera')) return 'bg-warning text-dark';
        if (s.includes('resuelt') || s.includes('cerrad')) return 'bg-success text-white';
        return 'bg-secondary text-white';
    };

    /**
     * Peticion AJAX para obtener mediaciones paginadas.
     */
    const getMediacionesPaginadas = (status, page) => {
        return new Promise((resolve) => {
            $.ajax({
                url: getFullUrl('reda/disputas/paginadas'),
                type: 'GET',
                data: { status, page },
                success: (data) => resolve(data),
                error: (x) => {
                    let respuestaServidor = {};
                    try { respuestaServidor = JSON.parse(x.responseText); } catch (e) { respuestaServidor = {}; }
                    resolve({
                        success: false,
                        mensaje_usuario: respuestaServidor.mensaje_usuario || (window.RedaAlojamientoJson["Error al cargar las mediaciones. Intente de nuevo."] || "Error al cargar las mediaciones. Intente de nuevo."),
                        code: x.status || 500
                    });
                }
            });
        });
    };

    /**
     * Peticion AJAX para obtener el HTML del modal de detalle.
     */
    const getHtmlDetalleMediacion = (id) => {
        return new Promise((resolve) => {
            $.ajax({
                url: getFullUrl('reda/disputas/get-detail-modal/' + id),
                type: 'GET',
                success: (data) => resolve(data),
                error: (x) => {
                    let respuestaServidor = {};
                    try { respuestaServidor = JSON.parse(x.responseText); } catch (e) { respuestaServidor = {}; }
                    resolve({
                        success: false,
                        mensaje_usuario: respuestaServidor.mensaje_usuario || (window.RedaAlojamientoJson["Error al cargar el detalle."] || "Error al cargar el detalle."),
                        code: x.status || 500
                    });
                }
            });
        });
    };

    /**
     * Inyecta dinámicamente las pestañas de estatus en la cabecera del listado.
     */
    const inyectarPestanasEstatus = () => {
        const header = $('#disputas-tabs-header');
        if (!header.length) return;

        // Seguridad para traducciones
        const trans = window.RedaAlojamientoJson || {};

        const estatus = [
            { id: 'todos', nombre: trans["Todos"] || "Todos", icono: todosSvg, contador: 0 },
            { id: 'abiertos', nombre: trans["Abiertos"] || "Abiertos", icono: abiertosSvg, contador: 0 },
            { id: 'revision', nombre: trans["En revisión"] || "En revisión", icono: enRevisionSvg, contador: 0 },
            { id: 'espera', nombre: trans["Esperando respuesta"] || "Esperando respuesta", icono: esperandoRespuestaSvg, contador: 0 },
            { id: 'resueltos', nombre: trans["Resueltos"] || "Resueltos", icono: resueltosSvg, contador: 0 },
            { id: 'cerrados', nombre: trans["Cerrados"] || "Cerrados", icono: cerradosSvg, contador: 0 }
        ];

        let html = `<div class="d-flex flex-nowrap border-bottom pb-2 reda-tabs-nav overflow-x-auto">`;

        estatus.forEach((e, index) => {
            const isActive = index === 0 ? 'active' : '';
            html += `
                <div class="disputa-tab-item px-3 py-2 mr-2 pointer text-center ${isActive}" data-status="${e.id}">
                    <div class="d-flex align-items-center justify-content-center mb-1 status-icon">
                        ${e.icono}
                    </div>
                    <div class="d-flex align-items-center justify-content-center">
                        <span class="text-14 font-weight-600">${e.nombre}</span>
                        <span class="badge badge-pill badge-success ml-2 text-10 d-none status-counter" id="counter-${e.id}">${e.contador}</span>
                    </div>
                </div>
            `;
        });

        html += `</div>`;
        header.html(html);
    };

    /**
     * Genera la línea de tiempo identificando el paso en español o traducido.
     */
    const generarTimelineHtml = (pasoActual) => {
        const trans = window.RedaAlojamientoJson || {};
        const pasos = [
            { id: 1, nombre: trans["Caso creado"] || "Caso creado", icono: 'fas fa-plus' },
            { id: 2, nombre: trans["Asignación a agente"] || "Asignación a agente", icono: 'fas fa-user-tie' },
            { id: 3, nombre: trans["En revisión"] || "En revisión", icono: 'fas fa-search' },
            { id: 4, nombre: trans["Solicitud de información adicional"] || "Solicitud de información adicional", icono: 'fas fa-info-circle' },
            { id: 5, nombre: trans["Análisis del caso"] || "Análisis del caso", icono: 'fas fa-balance-scale' },
            { id: 6, nombre: trans["Resuelto o escalado"] || "Resuelto o escalado", icono: 'fas fa-check-double' }
        ];

        const clavesPasos = [
            "Caso creado", "Asignación a agente", "En revisión",
            "Solicitud de información adicional", "Análisis del caso", "Resuelto o escalado"
        ];
        const currentIndex = pasos.findIndex((p, index) => p.nombre === pasoActual || clavesPasos[index] === pasoActual);

        let html = '';
        pasos.forEach((p, index) => {
            let statusClass = '';
            if (index < currentIndex) {
                statusClass = 'completed';
            } else if (index === currentIndex) {
                statusClass = 'active';
            }

            html += `
                <div class="timeline-item ${statusClass}" data-index="${index}">
                    <div class="timeline-icon">
                        <i class="${p.icono}"></i>
                    </div>
                    <span class="timeline-text">${p.nombre}</span>
                </div>
            `;
        });

        return { html, currentIndex };
    };

    /**
     * Renderiza la línea de tiempo en un contenedor específico.
     */
    const renderizarTimeline = (pasoActual, containerSelector = '#reda-timeline-container') => {
        const container = $(containerSelector);
        if (!container.length) return;

        const { html, currentIndex } = generarTimelineHtml(pasoActual);
        container.html(html);

        if (currentIndex !== -1) {
            const activeItem = container.find(`.timeline-item[data-index="${currentIndex}"]`);
            if (activeItem.length) {
                const scrollPos = activeItem.position().left + container.scrollLeft() - (container.width() / 2) + (activeItem.width() / 2);
                container.animate({ scrollLeft: scrollPos }, 500);
            }
        }
    };

    /**
     * Renderiza el bloque unificado de personas relacionadas.
     */
    const generarBloquePersonasHtml = (item) => {
        const trans = window.RedaAlojamientoJson || {};

        const agenteFoto = item.agente ? getFullUrl(item.agente.foto) : getFullUrl('public/img/unnamed.png');
        const anfitrionFoto = getFullUrl(item.anfitrion_foto);
        const turistaFoto = getFullUrl(item.turista_foto);

        const agenteNombre = item.agente ? item.agente.nombre : trans["Pendiente de asignación"] || "Pendiente de asignación";
        const agenteIcono = item.agente ? 'fas fa-user-tie' : 'fas fa-user-clock';
        const agenteClaseNombre = item.agente ? 'text-dark' : 'text-muted italic small leading-tight';

        // Identificación del demandante basada en ID y Rol inicial
        const demandanteLabel = ` - ${trans["demandante"] || "demandante"}`;

        const esDemandanteAnfitrion = item.id_usuario_anfitrion == item.id_usuario_inicial &&
                                     item.rol_usuario_inicial && 
                                     item.rol_usuario_inicial.toLowerCase().includes('anfitr');
                                     
        const esDemandanteTurista = item.id_usuario_turista == item.id_usuario_inicial && 
                                   item.rol_usuario_inicial && 
                                   item.rol_usuario_inicial.toLowerCase().includes('turist');

        const labelAnfitrion = (trans["Anfitrión"] || "Anfitrión") + (esDemandanteAnfitrion ? demandanteLabel : '') + ':';
        const labelTurista = (trans["Turista"] || "Turista") + (esDemandanteTurista ? demandanteLabel : '') + ':';

        return `
            <div class="personas-relacionadas-block">
                <div class="d-flex align-items-center mb-2">
                    <div class="avatar-mini mr-2">
                        <img src="${anfitrionFoto}" class="rounded-circle border reda-avatar-30">
                    </div>
                    <div class="d-flex flex-column overflow-hidden">
                        <span class="text-muted text-10 leading-tight">${labelAnfitrion}</span>
                        <span class="text-dark text-12 text-truncate" title="${item.anfitrion_nombre}">${item.anfitrion_nombre}</span>
                    </div>
                </div>
                <div class="d-flex align-items-center mb-2">
                    <div class="avatar-mini mr-2">
                        <img src="${turistaFoto}" class="rounded-circle border reda-avatar-30">
                    </div>
                    <div class="d-flex flex-column overflow-hidden">
                        <span class="text-muted text-10 leading-tight">${labelTurista}</span>
                        <span class="text-dark text-12 text-truncate" title="${item.turista_nombre}">${item.turista_nombre}</span>
                    </div>
                </div>
                <div class="d-flex align-items-center mb-3">
                    <div class="avatar-mini mr-2 position-relative">
                        <img src="${agenteFoto}" class="rounded-circle border reda-avatar-30">
                        <div class="position-absolute reda-status-badge-pos">
                            <div class="bg-white rounded-circle d-flex align-items-center justify-content-center shadow-sm reda-status-badge-icon">
                                <i class="${agenteIcono} text-6 text-success"></i>
                            </div>
                        </div>
                    </div>
                    <div class="d-flex flex-column overflow-hidden">
                        <span class="text-muted text-10 leading-tight">${trans["Agente:"] || "Agente:"}</span>
                        <span class="${agenteClaseNombre} text-12 text-truncate" title="${agenteNombre}">${agenteNombre}</span>
                    </div>
                </div>

                <div class="mt-2 d-flex justify-content-center">
                    <button class="btn btn-sm btn-outline-success font-weight-600 text-11 px-3 py-1 reda-btn-pill-small btn-ver-mensajes-mediacion" 
                            data-booking-id="${item.booking_id}" 
                            data-id="${item.id}">
                        <i class="far fa-comments mr-1"></i>
                        ${trans["Ver conversación"] || "Ver conversación"}(${item.conteo_mensajes_nuevos ?? 0})
                    </button>
                </div>
            </div>
        `;
    };

    /**
     * Obtiene los mensajes de la mediación vía Ajax.
     */
    const obtenerMensajesMediacion = (bookingId) => {
        return new Promise((resolve) => {
            $.ajax({
                url: getFullUrl('reda/disputas/mensajes/' + bookingId),
                type: 'GET',
                success: (data) => resolve(data),
                error: (x) => resolve({ success: false, mensaje_usuario: 'Error al cargar mensajes' })
            });
        });
    };

    /**
     * Envía un mensaje como usuario.
     */
    const enviarMensajeHuesped = (bookingId, message, receiverId) => {
        return new Promise((resolve) => {
            $.ajax({
                url: getFullUrl('reda/disputas/mensajes/store'),
                type: 'POST',
                data: {
                    booking_id: bookingId,
                    message: message,
                    receiver_id: receiverId,
                    _token: $('meta[name="csrf-token"]').attr('content')
                },
                success: (data) => resolve(data),
                error: (x) => {
                    let respuestaServidor = {};
                    try { respuestaServidor = JSON.parse(x.responseText); } catch (e) { respuestaServidor = {}; }
                    resolve({ 
                        success: false, 
                        mensaje_usuario: respuestaServidor.mensaje_usuario || (window.RedaAlojamientoJson["Error al enviar mensaje"] || "Error al enviar mensaje") 
                    });
                }
            });
        });
    };

    /**
     * Renderiza mensajes, contenido privado autorizado y acciones de información adicional.
     */
    const renderizarMensajes = (mensajes, booking, currentUserId) => {
        const container = $('#reda-mensajes-container');
        const trans = window.RedaAlojamientoJson || {};
        
        if (!mensajes || !mensajes.length) {
            container.html(`<div class="text-center py-5 text-muted italic">${trans["No hay mensajes en esta conversación."] || "No hay mensajes en esta conversación."}</div>`);
            return;
        }

        let html = '';
        mensajes.forEach(m => {
            // El usuario actual es el que envió el mensaje si m.sender_id coincide con el ID de la sesión
            // Y m.sender_type no es admin
            const esMio = (m.sender_id == currentUserId && (m.sender_type === 'user' || !m.sender_type)); 
            const claseMe = esMio ? 'me' : '';
            const nombreSender = m.sender_name || (trans["Sistema"] || "Sistema");
            const fotoSender = getFullUrl(m.sender_foto);
            const roleSender = m.sender_role ? m.sender_role : '';
            const solicitudId = Number(m.solicitud_informacion_id);
            const vigencia = Number(m.solicitud_vigencia_segundos);
            const textoAccion = m.solicitud_respondida
                ? (trans["Agregar más información"] || "Agregar más información")
                : (trans["Responder solicitud"] || "Responder solicitud");
            const accion = Number.isSafeInteger(solicitudId) && solicitudId > 0 && Number.isSafeInteger(vigencia) && vigencia > 0
                ? `<button type="button" class="btn btn-sm btn-outline-success mt-2 reda-abrir-informacion" data-solicitud="${solicitudId}" data-vigencia-segundos="${vigencia}">${$('<div>').text(textoAccion).html()}</button>`
                : '';

            html += `
                <div class="message-list-reda ${claseMe} d-flex align-items-start mb-3">
                    <div class="reda-avatar-container flex-shrink-0">
                        <img src="${fotoSender}" class="rounded-circle reda-avatar-30 shadow-sm border" title="${nombreSender} (${roleSender})">
                    </div>

                    <div class="d-flex flex-column msg-bubble-container">
                        <div class="msg-reda shadow-sm p-2 px-3">
                            <span class="d-block text-10 font-weight-700 text-uppercase mb-1 opacity-75">${nombreSender} (${roleSender})</span>
                            <p class="m-0 text-13">${$('<div>').text(m.message || '').html()}</p>
                            ${m.informacion_privada_html || ''}
                            ${accion}
                        </div>
                        <div class="time-reda text-10 mt-1 opacity-50">
                            ${m.created_at_humans || m.created_time || ''}
                            ${esMio ? `<i class="fas ${m.read == 1 ? 'fa-check-double text-primary' : 'fa-check'} ml-1" title="${m.read == 1 ? (window.RedaAlojamientoJson['Leído'] || 'Leído') : (window.RedaAlojamientoJson['Enviado'] || 'Enviado')}"></i>` : ''}
                        </div>
                    </div>
                </div>
            `;
        });
        container.html(html);
        $(document).trigger('reda:mensajes-actualizados');
        
        const scrollToBottom = () => {
            if (container.length) {
                container.scrollTop(container[0].scrollHeight);
            }
        };

        /** Actualiza el chat de mediación después de guardar una respuesta privada. */
        window.RedaActualizarChatInformacion = async () => {
            const bookingId = $('#btn-enviar-mensaje-reda').attr('data-booking-id');
            if (!bookingId) return;
            const datos = await obtenerMensajesMediacion(bookingId);
            if (!datos.success) throw new Error(datos.mensaje_usuario);
            if (String($('#btn-enviar-mensaje-reda').attr('data-booking-id')) !== String(bookingId)) return;
            renderizarMensajes(datos.respuesta.messages, datos.respuesta.booking, datos.respuesta.current_user_id);
        };

        scrollToBottom();
        setTimeout(scrollToBottom, 100);
    };

    /**
     * Abre el modal de mensajes.
     */
    const abrirMensajesMediacion = (bookingId, disputaId) => {
        const modalElement = $('#modal-mensajes-mediacion-reda');
        const container = $('#reda-mensajes-container');

        // Reset UI
        container.html('<div class="text-center py-5"><div class="spinner-border text-success" role="status"></div></div>');
        
        // Asignar ID al botón de envío para recuperarlo después
        $('#btn-enviar-mensaje-reda').attr('data-booking-id', bookingId);
        $('#input-mensaje-reda').val('');

        if (modalElement.length && typeof modalElement.modal === 'function') {
            modalElement.modal('show');
        }

        obtenerMensajesMediacion(bookingId).then((data) => {
            if (data.success) {
                renderizarMensajes(data.respuesta.messages, data.respuesta.booking, data.respuesta.current_user_id);
            } else {
                container.html(`<div class="alert alert-danger">${data.mensaje_usuario}</div>`);
            }
        });
    };

    /**
     * Aplica el zoom actual a la imagen del visor (Escritorio).
     */
    const applyZoom = () => {
        const img = $('#media-viewer-img');
        const container = $('#media-content-container');
        if (img.length && window.innerWidth >= 768) {
            if (currentZoom === 1) {
                // Estado inicial: Ajustar a pantalla con margen
                // Usamos flex centrado para el estado inicial
                container.css({
                    'display': 'flex',
                    'align-items': 'center',
                    'justify-content': 'center'
                });
                img.css({
                    'width': 'auto',
                    'height': 'auto',
                    'max-width': '90%',
                    'max-height': '80vh',
                    'cursor': 'default'
                });
                img.removeClass('zoom-active');
            } else {
                // Estado con zoom: Permitir desbordamiento y scroll en ambos ejes
                // Cambiamos a block para que el contenido ancho fuerce el scroll horizontal
                container.css({
                    'display': 'block',
                    'text-align': 'center'
                });
                
                const zoomFactor = currentZoom * 100;
                img.css({
                    'width': zoomFactor + '%',
                    'max-width': 'none',
                    'max-height': 'none',
                    'display': 'inline-block',
                    'vertical-align': 'middle',
                    'cursor': 'grab'
                });
                img.addClass('zoom-active');
            }
        }
    };

    /**
     * Abre el visor y conserva la posición y el foco al cerrar o usar Atrás.
     * @param {string} url - URL del archivo.
     * @param {string} nombre - Nombre del archivo.
     * @param {boolean} esImagen - Indica si el archivo es una imagen.
     * @param {HTMLElement} origen - Elemento desde el que se abre el visor.
     */
    const abrirMediaViewer = (url, nombre, esImagen, origen) => {
        const fullUrl = getFullUrl(url);
        let modalElement = $('#modal-media-viewer-reda');
        const trans = window.RedaAlojamientoJson || {};

        console.log('REDA: Intentando abrir visor para:', { fullUrl, nombre, esImagen });

        if (!modalElement.length) {
            console.warn('REDA: Modal no encontrado. Creándolo dinámicamente...');
            const modalHtml = `
                <div class="modal fade reda-media-viewer" id="modal-media-viewer-reda" tabindex="-1" role="dialog" aria-hidden="true">
                    <div class="modal-dialog modal-xl modal-dialog-centered" role="document" style="max-width: 95%;">
                        <div class="modal-content bg-dark text-white border border-secondary shadow-lg">
                            <div class="modal-header border-0 pb-0 d-flex align-items-center justify-content-between">
                                <h5 class="modal-title text-white text-16 font-weight-700 text-truncate mr-3" id="media-viewer-title"></h5>
                                <button type="button" class="close text-white opacity-100 m-0 p-0" data-dismiss="modal" aria-label="Close" style="text-shadow: none; outline: none;">
                                    <span aria-hidden="true" class="text-30">&times;</span>
                                </button>
                            </div>
                            <div class="modal-body p-0 position-relative bg-black-viewer" style="height: 85vh; overflow: hidden;">
                                <div class="zoom-controls position-absolute d-none d-md-flex" style="bottom: 25px; right: 25px; z-index: 1060; gap: 10px;">
                                    <button class="btn btn-dark border-secondary rounded-circle btn-zoom-out"><i class="fas fa-search-minus"></i></button>
                                    <button class="btn btn-dark border-secondary rounded-circle btn-zoom-reset"><i class="fas fa-undo"></i></button>
                                    <button class="btn btn-dark border-secondary rounded-circle btn-zoom-in"><i class="fas fa-search-plus"></i></button>
                                </div>
                                <div id="media-content-container" class="w-100 h-100 overflow-auto d-flex align-items-center justify-content-center" style="-webkit-overflow-scrolling: touch;"></div>
                            </div>
                        </div>
                    </div>
                </div>`;
            $('body').append(modalHtml);
            modalElement = $('#modal-media-viewer-reda');
        }

        currentZoom = 1;
        isDragging = false;
        
        const $container = $('#media-content-container');
        const $title = $('#media-viewer-title');
        
        if ($container.length) $container.html('<div class="spinner-border text-light" role="status"></div>');
        if ($title.length) $title.text(nombre);

        if (typeof modalElement.modal !== 'function') {
            console.error('REDA: Bootstrap modal logic not found.');
            window.open(fullUrl, '_blank');
            return;
        }

        const posicionPagina = { x: window.scrollX, y: window.scrollY };
        const posicionesContenedores = $(origen).parents().map(function () {
            return { elemento: this, arriba: this.scrollTop, izquierda: this.scrollLeft };
        }).get();
        visorMediosActivo = true;
        let visorCerrado = false;
        let visorVisible = false;
        let cierrePendiente = false;
        const modalIdState = 'viewer_' + Date.now();
        window.history.pushState({ modal_open: modalIdState }, '');
        const manejarAtras = () => {
            if (visorVisible) modalElement.modal('hide');
            else cierrePendiente = true;
        };
        window.addEventListener('popstate', manejarAtras, { once: true });

        modalElement.one('shown.bs.modal', () => {
            visorVisible = true;
            if (cierrePendiente) modalElement.modal('hide');
        });
        modalElement.one('hidden.bs.modal', () => {
            visorCerrado = true;
            window.removeEventListener('popstate', manejarAtras);
            if (window.history.state && window.history.state.modal_open === modalIdState) {
                window.history.back();
            }
            $container.empty();
            posicionesContenedores.forEach(posicion => {
                posicion.elemento.scrollTop = posicion.arriba;
                posicion.elemento.scrollLeft = posicion.izquierda;
            });
            window.scrollTo(posicionPagina.x, posicionPagina.y);
            if (origen?.isConnected) origen.focus({ preventScroll: true });
            requestAnimationFrame(() => { visorMediosActivo = false; });
        });
        modalElement.modal('show');

        const esPDF = esArchivoPDF(nombre) || esArchivoPDF(fullUrl);

        // Ocultar controles de zoom por defecto en todos los tamaños (Reset)
        $('.zoom-controls').addClass('d-none').removeClass('d-md-flex');

        if (esImagen) {
            const img = new Image();
            img.onload = () => {
                if (!visorCerrado && $container.length) {
                    $container.html(`<img src="${fullUrl}" id="media-viewer-img" class="img-fluid">`);
                    
                    // Aplicamos el patrón estándar de Bootstrap 4.5 para "Oculto en móvil, Visible en Desktop"
                    // En BS4, d-md-flex sobrescribe a d-none en pantallas MD+ debido a la prioridad de media queries
                    $('.zoom-controls').addClass('d-none').addClass('d-md-flex');
                    
                    applyZoom();

                    const $img = $('#media-viewer-img');
                    $img.on('mousedown', function(e) {
                        if (currentZoom > 1) {
                            isDragging = true;
                            startX = e.pageX - $container.offset().left;
                            startY = e.pageY - $container.offset().top;
                            scrollLeft = $container.scrollLeft();
                            scrollTop = $container.scrollTop();
                            $img.css('cursor', 'grabbing');
                            e.preventDefault();
                        }
                    });
                }
            };
            img.onerror = () => {
                if (!visorCerrado && $container.length) {
                    $container.html(`<p class="text-white">${trans["Error al cargar la imagen"] || "Error al cargar la imagen"}</p>`);
                }
            };
            img.src = fullUrl;
        } else if (esPDF) {
            if ($container.length) {
                $container.html(`<iframe src="${fullUrl}" width="100%" height="100%" style="border: none; background: white; min-height: 80vh;"></iframe>`);
            }
        } else {
            if ($container.length) {
                $container.html(`<p class="text-white">${trans["Archivo no soportado"] || "Archivo no soportado"}</p>`);
            }
        }
    };

    /**
     * Genera el HTML de adjuntos escapando nombres y reconociendo PDF privados.
     */
    const generarListaAdjuntosHtml = (adjuntos) => {
        const trans = window.RedaAlojamientoJson || {};
        if (!adjuntos || !adjuntos.length) {
            return `<p class="text-11 text-muted italic">${trans["Sin archivos adjuntos"] || "Sin archivos adjuntos"}</p>`;
        }

        let html = '<div class="list-group list-group-flush border-top border-bottom">';
        adjuntos.forEach(file => {
            const fullFileUrl = getFullUrl(file.url);
            const icon = file.es_imagen ? 'far fa-image' : 'far fa-file-alt';
            const esPDF = esArchivoPDF(file.nombre);
            const esViewable = file.es_imagen || esPDF;
            const nombreSeguro = $('<div>').text(file.nombre || '').html().replace(/"/g, '&quot;');

            if (esViewable) {
                html += `
                    <div class="list-group-item list-group-item-action py-2 px-0 d-flex align-items-center border-0 bg-transparent pointer reda-viewer-trigger" 
                         data-url="${fullFileUrl}" data-nombre="${nombreSeguro}" data-es-imagen="${file.es_imagen}">
                        <div class="mr-2 bg-light-soft rounded d-flex align-items-center justify-content-center reda-adjunto-icon-box">
                            <i class="${icon} text-success text-10"></i>
                        </div>
                        <span class="text-11 text-dark text-truncate" title="${nombreSeguro}">${nombreSeguro}</span>
                    </div>
                `;
            } else {
                html += `
                    <a href="${fullFileUrl}" target="_blank" class="list-group-item list-group-item-action py-2 px-0 d-flex align-items-center border-0 bg-transparent">
                        <div class="mr-2 bg-light-soft rounded d-flex align-items-center justify-content-center reda-adjunto-icon-box">
                            <i class="${icon} text-success text-10"></i>
                        </div>
                        <span class="text-11 text-dark text-truncate" title="${nombreSeguro}">${nombreSeguro}</span>
                    </a>
                `;
            }
        });
        html += '</div>';
        return html;
    };

    /**
     * Renderiza la cabecera informativa de la mediación (Estatus, ID, Motivo).
     */
    const renderizarCabeceraMediacion = (item, containerSelector) => {
        const container = $(containerSelector);
        if (!container.length) return;
        const badgeClass = getStatusBadgeClass(item.estado);
        const statusText = formatStatusText(item.estado);

        let html = `
            <div class="mediacion-cabecera-principal mb-2">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <span class="badge ${badgeClass} font-weight-600 py-2 px-3 text-12 shadow-sm">${statusText}</span>
                    <span class="text-muted font-weight-600 text-14">ID: #${item.id}</span>
                </div>
                <h5 class="font-weight-500 text-dark text-20 mb-0 leading-tight reda-motivo-clamped cursor-pointer reda-expandible" title="${item.motivo}">${item.motivo}</h5>
                <div class="mt-2">
                    <p class="text-12 text-muted mb-0 reda-property-name-clamped cursor-pointer reda-expandible" title="${item.propiedad_nombre}">
                        <i class="fas fa-home mr-1"></i>${item.propiedad_nombre}
                    </p>
                </div>
            </div>
        `;
        container.html(html);

        if (containerSelector === '#disputas-header-content') {
            $('#disputas-cabecera-lateral').removeClass('d-none');
        }
    };

    /**
     * Renderiza la información de la reservación asociada.
     */
    const renderizarReservacionMediacion = (item, containerSelector) => {
        const container = $(containerSelector);
        if (!container.length) return;
        const trans = window.RedaAlojamientoJson || {};

        let html = `
            <div class="reservacion-detalle-sidebar">
                <div class="d-flex align-items-center mb-3">
                    <div class="mr-3">
                        <img src="${item.propiedad_foto}" class="rounded border object-fit-cover reda-reservacion-thumb reda-reservacion-thumb-size">
                    </div>
                    <div class="overflow-hidden">
                        <h6 class="text-13 font-weight-700 text-dark mb-0 text-truncate" title="${item.propiedad_nombre}">${item.propiedad_nombre}</h6>
                        <p class="text-11 text-muted mb-0 text-truncate"><i class="fas fa-map-marker-alt mr-1"></i>${item.propiedad_ubicacion}</p>
                    </div>
                </div>

                <div class="row no-gutters border-top pt-3">
                    <div class="col-6 border-right pr-2">
                        <span class="text-muted text-10 d-block text-uppercase letter-spacing-1">${trans["Llegada"] || "Llegada"}</span>
                        <span class="text-12 font-weight-600 text-dark">${item.booking_start_date}</span>
                    </div>
                    <div class="col-6 pl-2">
                        <span class="text-muted text-10 d-block text-uppercase letter-spacing-1">${trans["Salida"] || "Salida"}</span>
                        <span class="text-12 font-weight-600 text-dark">${item.booking_end_date}</span>
                    </div>
                </div>

                <div class="mt-3 pt-2 border-top">
                    <div class="d-flex justify-content-between">
                        <span class="text-muted text-11">${trans["Huéspedes"] || "Huéspedes"}</span>
                        <span class="text-11 font-weight-600 text-dark">${item.booking_guest}</span>
                    </div>
                </div>
            </div>
        `;
        container.html(html);

        if (containerSelector === '#disputas-reservacion-content') {
            $('#disputas-reservacion-sidebar').removeClass('d-none');
        }
    };

    /** Renderiza el detalle y carga al final las contribuciones privadas del participante. */
    const renderizarResumenMediacion = (item, containerSelector) => {
        const container = $(containerSelector);
        if (!container.length) return;
        const trans = window.RedaAlojamientoJson || {};

        let prioridadHtml = '';
        if (item.prioridad) {
            let colorClass = 'text-info';
            if (item.prioridad === 'Alta') colorClass = 'text-danger';
            else if (item.prioridad === 'Media') colorClass = 'text-warning';
            prioridadHtml = `<span class="${colorClass}">${item.prioridad}</span>`;
        }

        let html = `
            <div class="mediacion-resumen-detalle">
                <div class="detalles-extra-collapsible mb-0" id="detalles-extra-${item.id}">
                    <div class="pt-1">
                        <div class="d-flex justify-content-between mb-2">
                            <span class="text-muted small">${trans["Prioridad"] || "Prioridad"}</span>
                            ${prioridadHtml}
                        </div>
                        <div class="d-flex justify-content-between mb-2 align-items-center">
                            <span class="text-muted small">${trans["Actualizado"] || "Actualizado"}</span>
                            <span class="text-muted small">${item.actualizado_hace || ''}</span>
                        </div>
                        <div class="d-flex justify-content-between mb-2 align-items-center">
                            <span class="text-muted small">${trans["Creado el"] || "Creado el"}</span>
                            <span class="text-muted small">${item.fecha_apertura}</span>
                        </div>
                    </div>
                    <div class="mt-4 pt-3 border-top bg-light-soft p-3 rounded border">
                        <h6 class="text-12 font-weight-700 mb-3 text-muted text-uppercase">${trans["Personas relacionadas"] || "Personas relacionadas"}</h6>
                        ${generarBloquePersonasHtml(item)}
                    </div>
                    <div class="mt-4 reda-historial-propio" data-disputa="${item.id}">
                        <h6 class="text-12 font-weight-700 mb-3 text-muted text-uppercase">${trans["Mi historial"] || "Mi historial"}</h6>
                        <div class="reda-historial-propio-elementos" aria-live="polite"></div>
                        <div class="d-flex align-items-center justify-content-between mt-2">
                            <button type="button" class="btn btn-sm btn-outline-secondary reda-historial-propio-anterior" disabled>${trans["Anterior"] || "Anterior"}</button>
                            <span class="small reda-historial-propio-pagina"></span>
                            <button type="button" class="btn btn-sm btn-outline-secondary reda-historial-propio-siguiente" disabled>${trans["Siguiente"] || "Siguiente"}</button>
                        </div>
                    </div>
                </div>
            </div>
        `;
        container.html(html);
        cargarHistorialPropio(item.id, 1, container.find('.reda-historial-propio'));
    };

    /** Consulta y muestra una página de contribuciones propias sin interpretar texto como HTML. */
    const cargarHistorialPropio = async (id, pagina, historial) => {
        const trans = window.RedaAlojamientoJson || {};
        const contenido = historial.find('.reda-historial-propio-elementos');
        contenido.text(trans["Cargando historial..."] || "Cargando historial...");
        window.RedaNotificaciones.esperar();
        try {
            const resultado = await $.ajax({ url: APP_URL + '/reda/disputas/' + id + '/historial-propio', type: 'GET', data: { page: pagina } });
            if (!historial[0].isConnected) return;
            const datos = resultado.respuesta;
            contenido.empty();
            if (!datos.elementos.length) $('<p class="small text-muted"></p>').text(trans["No hay eventos para mostrar."] || "No hay eventos para mostrar.").appendTo(contenido);
            datos.elementos.forEach(evento => {
                const tarjeta = $('<article class="border rounded p-2 mb-2"></article>').appendTo(contenido);
                $('<strong class="d-block"></strong>').text(evento.titulo || '').appendTo(tarjeta);
                $('<small class="d-block text-muted mb-2"></small>').text(evento.fecha || '').appendTo(tarjeta);
                if (evento.texto) $('<p class="reda-respuesta-privada mb-2"></p>').text(evento.texto).appendTo(tarjeta);
                (evento.archivos || []).forEach(archivo => {
                    const nombre = archivo.nombre || (trans["Ver archivo"] || "Ver archivo");
                    if (archivo.es_imagen || esArchivoPDF(nombre)) {
                        $('<button type="button" class="btn btn-link btn-sm d-block text-left px-0 reda-viewer-trigger"></button>')
                            .attr({ 'data-url': getFullUrl(archivo.url), 'data-nombre': nombre, 'data-es-imagen': String(!!archivo.es_imagen) })
                            .text(nombre).appendTo(tarjeta);
                    } else {
                        $('<a class="d-block text-truncate" target="_blank" rel="noopener noreferrer"></a>')
                            .attr('href', archivo.url).text(nombre).appendTo(tarjeta);
                    }
                });
            });
            historial.find('.reda-historial-propio-pagina').text(datos.pagina + ' / ' + datos.ultima_pagina);
            historial.find('.reda-historial-propio-anterior').prop('disabled', datos.pagina <= 1).data('pagina', datos.pagina - 1);
            historial.find('.reda-historial-propio-siguiente').prop('disabled', datos.pagina >= datos.ultima_pagina).data('pagina', datos.pagina + 1);
        } catch (error) {
            contenido.empty();
            $('<p class="small text-danger"></p>').text(error.responseJSON?.mensaje_usuario || (trans["No se pudo cargar el historial."] || "No se pudo cargar el historial.")).appendTo(contenido);
        } finally {
            window.RedaNotificaciones.ocultar();
        }
    };

    /**
     * Inicializa un observador para detectar qué mediación está en el centro visual del móvil.
     */
    const inicializarObservadorEnfoque = () => {
        if (window.innerWidth >= 768) return;

        if (observadorEnfoque) {
            observadorEnfoque.disconnect();
        }

        const options = {
            root: null,
            rootMargin: '-30% 0px -30% 0px', // Área central de detección
            threshold: 0.6
        };

        observadorEnfoque = new IntersectionObserver((entries) => {
            if (visorMediosActivo) return;
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    const id = $(entry.target).attr('data-id');
                    if (id && id != mediacionSeleccionadaId) {
                        seleccionarMediacion(id, false); // No scroll automático en scroll manual
                    }
                }
            });
        }, options);

        $('.container-mediacion').each(function() {
            observadorEnfoque.observe(this);
        });
    };

    const seleccionarMediacion = (id, conScroll = false) => {
        if (mediacionSeleccionadaId == id && !conScroll) return;
        mediacionSeleccionadaId = id;
        const item = mediacionesCargadas.find(m => m.id == id);
        if (!item) return;

        $('.card-mediacion').removeClass('active-mediacion');
        $(`.card-mediacion[data-id="${id}"]`).addClass('active-mediacion');

        renderizarCabeceraMediacion(item, '#disputas-header-content');
        renderizarTimeline(item.paso_actual, '#reda-timeline-container');
        renderizarReservacionMediacion(item, '#disputas-reservacion-content');
        renderizarResumenMediacion(item, '#disputas-info-extra-content');

        // Preparar UI Móvil (Tab de Ver Detalle)
        const trans = window.RedaAlojamientoJson || {};

        // Limpiar estados previos en móvil
        $('.mobile-detail-toggle').addClass('d-none');
        $('.mobile-detail-content').addClass('d-none');

        // Mostrar solo el toggle de la mediación activa
        const currentToggleWrapper = $(`#mobile-detail-${id}`);
        const currentToggle = currentToggleWrapper.find('.mobile-detail-toggle');
        currentToggle.removeClass('d-none');

        // Resetear el estado del icono y texto a "Mostrar" (cerrado)
        const icon = currentToggle.find('.toggle-icon');
        const text = currentToggle.find('.toggle-text');
        icon.removeClass('fa-chevron-up').addClass('fa-chevron-down');
        text.text(trans["Mostrar información adicional"] || "Mostrar información adicional");

        if (conScroll && window.innerWidth < 768) {
            const element = document.querySelector(`.container-mediacion[data-id="${id}"]`);
            if (element) element.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
    };

    const renderizarLista = (items) => {
        const container = $('#disputas-list-container');
        const trans = window.RedaAlojamientoJson || {};
        
        if (!items || !items.length) {
            container.html(`<div class="text-center p-5"><img src="${getFullUrl('public/img/unnamed.png')}" class="img-fluid reda-img-empty-state"><p class="mt-3">No hay mediaciones</p></div>`);
            return;
        }

        let html = '<div class="row mt-4 m-0">';
        items.forEach(item => {
            const badgeClass = getStatusBadgeClass(item.estado);
            const statusText = formatStatusText(item.estado);

            // Prioridad con color
            let prioridadHtml = '';
            if (item.prioridad) {
                let colorClass = 'text-info';
                if (item.prioridad === 'Alta') colorClass = 'text-danger';
                else if (item.prioridad === 'Media') colorClass = 'text-warning';
                prioridadHtml = `<span class="${colorClass}">${item.prioridad}</span>`;
            }

            html += `
                <div class="col-md-12 px-3 mb-4 container-mediacion" data-id="${item.id}">
                    <div class="card border rounded-3 card-mediacion pointer shadow-sm-hover" data-id="${item.id}">
                        <div class="card-body p-0">
                            <div class="row m-0">
                                <div class="col-md-4 p-0">
                                    <div class="img-container h-100 bg-light d-flex align-items-center justify-content-center border-right">
                                        <img src="${item.propiedad_foto}" class="img-fluid w-100 h-100 object-fit-cover rounded-start">
                                    </div>
                                </div>
                                <div class="col-md-4 p-4 border-right">
                                    <div class="mb-2 d-flex justify-content-between align-items-center">
                                        <span class="badge ${badgeClass}">${statusText}</span>
                                        <span class="text-muted small font-weight-600">ID: #${item.id}</span>
                                    </div>
                                    <h5 class="text-18 font-weight-500 text-color mb-1 reda-motivo-clamped cursor-pointer reda-expandible" title="${item.motivo}">${item.motivo}</h5>
                                    <div class="mt-2 mb-3">
                                        <p class="text-12 text-muted mb-0 reda-property-name-clamped cursor-pointer reda-expandible" title="${item.propiedad_nombre}">
                                            <i class="fas fa-home mr-1"></i>${item.propiedad_nombre}
                                        </p>
                                    </div>

                                    ${item.prioridad ? `
                                        <div class="text-muted small mb-1">
                                            <i class="fas fa-exclamation-circle mr-1"></i> ${trans["Prioridad"] || "Prioridad"}: ${prioridadHtml}
                                        </div>
                                    ` : ''}

                                    <div class="d-flex flex-column mt-3">
                                        <div class="text-muted small">
                                            <i class="far fa-clock mr-1"></i> ${trans["Actualizado"] || "Actualizado"} <span class="text-dark">${item.actualizado_hace || ''}</span>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-4 p-4 d-flex flex-column justify-content-center bg-light-soft">
                                    ${generarBloquePersonasHtml(item)}
                                </div>
                            </div>

                            <!-- Mobile Detail Section -->
                            <div class="mobile-detail-wrapper d-md-none" id="mobile-detail-${item.id}">
                                <div class="mobile-detail-toggle py-3 px-4 border-top bg-light d-none align-items-center justify-content-between pointer" data-id="${item.id}">
                                    <span class="text-14 fw-600 toggle-text">${trans["Mostrar información adicional"] || "Mostrar información adicional"}</span>
                                    <i class="fas fa-chevron-down toggle-icon"></i>
                                </div>
                                <div class="mobile-detail-content p-4 border-top bg-white d-none">
                                    <div class="mobile-header-wrapper mb-4">
                                        <div class="mobile-header-container"></div>
                                    </div>
                                    <div class="mobile-timeline-wrapper mb-4">
                                        <div class="reda-timeline-carousel mobile-timeline-container"></div>
                                    </div>
                                    <div class="mobile-reservacion-wrapper mb-4">
                                        <h6 class="fw-600 mb-3 text-14 border-bottom pb-2">${trans["Reservación"] || "Reservación"}</h6>
                                        <div class="mobile-reservacion-container"></div>
                                    </div>
                                    <div class="mobile-resumen-wrapper mb-3">
                                        <h6 class="fw-600 mb-3 text-14 border-bottom pb-2">${trans["Información adicional"] || "Información adicional"}</h6>
                                        <div class="mobile-resumen-container"></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            `;
        });
        html += '</div>';
        container.html(html);

        // Inicializar el observador de enfoque en móvil
        setTimeout(inicializarObservadorEnfoque, 300);
    };

    const cargarMediaciones = (status, page = 1) => {
        if (window.RedaNotificaciones && typeof window.RedaNotificaciones.esperar === 'function') window.RedaNotificaciones.esperar();

        getMediacionesPaginadas(status, page).then((data) => {
            if (data.success) {
                mediacionesCargadas = data.respuesta.data;
                renderizarLista(mediacionesCargadas);
            }
            if (window.RedaNotificaciones && typeof window.RedaNotificaciones.ocultar === 'function') window.RedaNotificaciones.ocultar();
            if (data.success && mediacionesCargadas.length > 0) seleccionarMediacion(mediacionesCargadas[0].id, false);
        });
    };

    /** Adapta el panel principal sin sustituir el listado, sus controles ni sus eventos. */
    const organizarInterfazMediaciones = () => {
        const listado = $(containerId);
        const contenido = listado.closest('.container-fluid');
        const panel = contenido.parent('.main-panel');
        const pagina = panel.closest('.margin-top-85');
        const barra = contenido.find('.list-bacground').first();
        const titulo = barra.find('span').first().text().trim();
        const subtitulo = $('#reda-timeline-container > p').first().text().trim();
        if (!listado.length || !contenido.length || !panel.length || !pagina.length || !barra.length || !titulo) {
            console.error('No se pudo preparar el diseño de mediaciones: faltan elementos originales.');
            return;
        }

        pagina.addClass('reda-area-usuario-pagina');
        panel.addClass('reda-area-usuario reda-mediaciones-usuario');
        $('#modal-mensajes-mediacion-reda').addClass('reda-area-usuario reda-mediaciones-usuario__modal');
        agregarEncabezadoArea(contenido, titulo, subtitulo);
        if (contenido.children('.reda-area-usuario__encabezado').length) {
            barra.addClass('reda-mediaciones-usuario__titulo-original');
        }
        agregarBarraMovilUsuario(pagina);
    };

    $(function() {
        if ($(containerId).length) {
            organizarInterfazMediaciones();
            
            // 1. VISOR DE MEDIOS - REGISTRO TEMPRANO (Prioridad Alta)
            $(document).on('click', '.reda-viewer-trigger', function(e) {
                e.stopImmediatePropagation();
                e.preventDefault();
                
                const $this = $(this);
                const url = $this.data('url') || $this.attr('data-url');
                const nombre = $this.data('nombre') || $this.attr('data-nombre');
                const esImagenAttr = $this.data('es-imagen') || $this.attr('data-es-imagen');
                const esImagen = esImagenAttr === 'true' || esImagenAttr === '1' || esImagenAttr === true || esImagenAttr === 1;
                
                console.log('REDA: Trigger visor detectado:', { url, nombre, esImagen });
                abrirMediaViewer(url, nombre, esImagen, this);
            });

            inyectarPestanasEstatus();

            $(document).on('click', '.disputa-tab-item', function() {
                $('.disputa-tab-item').removeClass('active');
                $(this).addClass('active');
                cargarMediaciones($(this).attr('data-status'));
            });

            $(document).on('click', '.reda-historial-propio-anterior, .reda-historial-propio-siguiente', function (evento) {
                evento.stopPropagation();
                const historial = $(this).closest('.reda-historial-propio');
                cargarHistorialPropio(historial.data('disputa'), $(this).data('pagina'), historial);
            });

            $(document).on('click', '.card-mediacion', function(e) {
                if ($(e.target).closest('.reda-expandible').length || 
                    $(e.target).closest('.btn-ver-mensajes-mediacion').length ||
                    $(e.target).closest('.reda-viewer-trigger').length) return;
                seleccionarMediacion($(this).attr('data-id'), true);
            });

            // Manejo de expansión independiente para textos largos (Unificado)
            $(document).on('click', '.reda-expandible', function(e) {
                e.preventDefault();
                e.stopPropagation();
                $(this).toggleClass('expanded');
            });

            // Manejo de clics en el toggle de detalle móvil
            $(document).on('click', '.mobile-detail-toggle', function(e) {
                e.stopPropagation();
                const id = $(this).attr('data-id');
                const content = $(`#mobile-detail-${id} .mobile-detail-content`);
                const icon = $(this).find('.toggle-icon');
                const text = $(this).find('.toggle-text');
                const trans = window.RedaAlojamientoJson || {};

                if (content.hasClass('d-none')) {
                    // Expandir
                    content.removeClass('d-none');
                    icon.removeClass('fa-chevron-down').addClass('fa-chevron-up');
                    text.text(trans["Ocultar información adicional"] || "Ocultar información adicional");

                    // Cargar contenido en los contenedores móviles
                    const item = mediacionesCargadas.find(m => m.id == id);
                    if (item) {
                        renderizarCabeceraMediacion(item, `#mobile-detail-${id} .mobile-header-container`);
                        renderizarTimeline(item.paso_actual, `#mobile-detail-${id} .mobile-timeline-container`);
                        renderizarReservacionMediacion(item, `#mobile-detail-${id} .mobile-reservacion-container`);
                        renderizarResumenMediacion(item, `#mobile-detail-${id} .mobile-resumen-container`);
                    }
                } else {
                    // Contraer
                    content.addClass('d-none');
                    icon.removeClass('fa-chevron-up').addClass('fa-chevron-down');
                    text.text(trans["Mostrar información adicional"] || "Mostrar información adicional");
                }
            });

            $(document).off('click', '.btn-ver-mensajes-mediacion').on('click', '.btn-ver-mensajes-mediacion', function(e) {
                e.preventDefault();
                e.stopPropagation();
                const bookingId = $(this).attr('data-booking-id') || $(this).data('booking-id');
                abrirMensajesMediacion(bookingId);
            });

            $(document).off('keydown', '#input-mensaje-reda').on('keydown', '#input-mensaje-reda', function(e) {
                if (e.which === 13) {
                    e.preventDefault();
                    e.stopPropagation();
                    $('#btn-enviar-mensaje-reda').click();
                }
            });

            $(document).off('click', '#btn-enviar-mensaje-reda').on('click', '#btn-enviar-mensaje-reda', function(e) {
                e.preventDefault();
                e.stopImmediatePropagation();
                
                const $btn = $(this);
                const bookingId = $btn.attr('data-booking-id') || $btn.data('booking-id');
                const message = $('#input-mensaje-reda').val().trim();

                if (!message) return;
                
                if (!bookingId) {
                    const msgErrId = window.RedaAlojamientoJson["Error: No se identificó la reservación. Cierre el chat y ábralo de nuevo."] || "Error: No se identificó la reservación. Cierre el chat y ábralo de nuevo.";
                    alert(msgErrId);
                    return;
                }

                if (window.RedaNotificaciones && typeof window.RedaNotificaciones.esperar === 'function') window.RedaNotificaciones.esperar();

                enviarMensajeHuesped(bookingId, message, 0).then((response) => {
                    if (window.RedaNotificaciones && typeof window.RedaNotificaciones.ocultar === 'function') window.RedaNotificaciones.ocultar();

                    if (response.success) {
                        $('#input-mensaje-reda').val('');
                        obtenerMensajesMediacion(bookingId).then((data) => {
                            if (data.success) {
                                renderizarMensajes(data.respuesta.messages, data.respuesta.booking, data.respuesta.current_user_id);
                            }
                        });
                    } else {
                        const msgErr = response.mensaje_usuario || 'Error al enviar mensaje';
                        alert(msgErr);
                    }
                }).catch(err => {
                    console.error('REDA: Excepción al enviar mensaje:', err);
                    if (window.RedaNotificaciones && typeof window.RedaNotificaciones.esperar === 'function') window.RedaNotificaciones.ocultar();
                });
            });

            $(document).on('click', '.btn-zoom-in', function() {
                if (window.innerWidth < 768) return;
                currentZoom = Math.min(currentZoom + zoomStep, maxZoom);
                applyZoom();
            });

            $(document).on('click', '.btn-zoom-out', function() {
                if (window.innerWidth < 768) return;
                currentZoom = Math.max(currentZoom - zoomStep, minZoom);
                applyZoom();
            });

            $(document).on('click', '.btn-zoom-reset', function() {
                if (window.innerWidth < 768) return;
                currentZoom = 1;
                applyZoom();
            });

            // Zoom con la rueda del ratón (Escritorio)
            $('#media-content-container').on('wheel', function(e) {
                if (window.innerWidth < 768 || !$('#media-viewer-img').length) return;
                e.preventDefault();
                if (e.originalEvent.deltaY < 0) {
                    currentZoom = Math.min(currentZoom + zoomStep, maxZoom);
                } else {
                    currentZoom = Math.max(currentZoom - zoomStep, minZoom);
                }
                applyZoom();
            });

            // Manejo global para soltar el arrastre
            $(window).on('mousemove', function(e) {
                if (isDragging && window.innerWidth >= 768) {
                    const container = $('#media-content-container');
                    const x = e.pageX - container.offset().left;
                    const y = e.pageY - container.offset().top;
                    const walkX = (x - startX);
                    const walkY = (y - startY);
                    container.scrollLeft(scrollLeft - walkX);
                    container.scrollTop(scrollTop - walkY);
                }
            });

            $(window).on('mouseup', function() {
                if (isDragging) {
                    isDragging = false;
                    $('#media-viewer-img').css('cursor', 'grab');
                }
            });

            cargarMediaciones('todos');
        }
    });

})(jQuery);
