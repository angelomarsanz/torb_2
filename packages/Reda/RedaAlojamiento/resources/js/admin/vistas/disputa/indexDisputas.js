/**
 * Resumen: Controlador de administración para el panel de mediaciones (Disputas).
 * Este archivo gestiona la lógica del dashboard de mediaciones para el administrador,
 * permitiendo filtrar por estados, visualizar el progreso en la línea de tiempo,
 * gestionar mensajes, solicitudes privadas, respuestas y auditoría cronológica de las mediaciones.
 * Sincroniza el paso de asignación con las líneas de tiempo de escritorio y móvil
 * permite cambiar el paso a «En revisión», sustituir borradores con respuestas rápidas y solicitar información con plantillas y campo de altura ajustable
 * hasta cinco archivos complementarios previsualizados e historiales separados por actor,
 * abreviados inicialmente y situados después de las personas y la conversación;
 * abre sus imágenes y PDF en el visor conservando la posición del historial.
 */
import {
    todosSvg,
    abiertosSvg,
    enRevisionSvg,
    esperandoRespuestaSvg,
    resueltosSvg,
    cerradosSvg
} from '../../../general/iconos';
import { crearSelectorAdjuntosInformacion } from '../../../general/selectorAdjuntosInformacion';

(function($) {
    "use strict";

    const containerId = '#index_disputas_admin';
    let mediacionesCargadas = [];
    let mediacionSeleccionadaId = null;
    let observadorEnfoque = null;
    let visorMediosActivo = false;
    let agentesDisponibles = [];
    let rolAdminActual = window.RedaAdminAccess?.roleId ?? window.RedaAdminUser?.roleId ?? null;
    let adminIdActual = window.RedaAdminAccess?.adminId ?? window.RedaAdminUser?.id ?? null;

    // Estado para el visor de medios
    let currentZoom = 1;
    let translateX = 0;
    let translateY = 0;
    const zoomStep = 0.2;
    const maxZoom = 4;
    const minZoom = 1;

    // Estado para arrastrar (Panning)
    let isDragging = false;
    let lastMouseX, lastMouseY;

    /**
     * Construye la URL completa para un recurso, manejando prefijos y barras.
     * @param {string} path - Ruta relativa del archivo.
     * @returns {string} URL completa.
     */
    const getFullUrl = (path) => {
        if (!path) return `${APP_URL}/public/img/unnamed.png`;
        if (path.startsWith('http')) return path;
        // Eliminar slash inicial si existe para evitar doble slash al unir con APP_URL
        const cleanPath = path.startsWith('/') ? path.substring(1) : path;
        return `${APP_URL}/${cleanPath}`;
    };

    /**
     * Determina si una URL apunta a un archivo PDF.
     * @param {string} url - URL del archivo a verificar.
     * @returns {boolean} True si es PDF.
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
     * Capitaliza la primera letra de un texto de estatus.
     * @param {string} text - Texto del estatus.
     * @returns {string} Texto formateado.
     */
    const formatStatusText = (text) => {
        if (!text) return '';
        return text.charAt(0).toUpperCase() + text.slice(1).toLowerCase();
    };

    /**
     * Retorna la clase CSS de Bootstrap para el badge según el estatus de la mediación.
     * @param {string} status - Estatus del caso.
     * @returns {string} Clase CSS.
     */
    const getStatusBadgeClass = (status) => {
        if (!status) return 'bg-secondary text-white';
        const s = status.toLowerCase();
        if (s.includes('abiert')) return 'bg-orange text-white';
        if (s.includes('revis')) return 'bg-info text-white';
        if (s.includes('espera')) return 'bg-warning text-dark';
        if (s.includes('resuelt') || s.includes('cerrad')) return 'bg-success text-white';
        return 'bg-secondary text-white';
    };

    /**
     * Petición AJAX para obtener el listado de mediaciones paginado y filtrado (Admin).
     * @param {string} estatus - Filtro de estado.
     * @param {number} pagina - Número de página.
     * @param {number|string|null} mostrarId - Mediación a localizar en el filtro de revisión.
     * @returns {Promise} Promesa con la respuesta del servidor.
     */
    const obtenerMediacionesPaginadas = (estatus, pagina, mostrarId = null) => {
        return new Promise((resolve) => {
            $.ajax({
                url: APP_URL + '/admin/reda/disputas/get-listado',
                type: 'GET',
                data: { status: estatus, page: pagina, mostrar_id: mostrarId },
                success: (data) => resolve(data),
                error: (x) => {
                    let respuestaServidor = {};
                    try {
                        respuestaServidor = JSON.parse(x.responseText);
                    } catch (e) {
                        respuestaServidor = {};
                    }

                    const mensajeErrorBase = window.RedaAlojamientoJson["Error en el servidor de Torbian"] || 'Error en el servidor de Torbian';
                    const detalleError = respuestaServidor.message ? `<br />${respuestaServidor.message}` : '';

                    let respuesta = {
                        'success': false,
                        'message' : window.RedaAlojamientoJson["Error al cargar las mediaciones. Intente de nuevo."] || 'Error al cargar las mediaciones. Intente de nuevo.',
                        'mensaje_usuario': respuestaServidor.mensaje_usuario ?? `${mensajeErrorBase}.${detalleError}`,
                        'respuesta': respuestaServidor.respuesta || '',
                        'code': x.status !== 0 ? x.status : 504,
                    };
                    resolve(respuesta);
                }
            });
        });
    };

    /**
     * Obtiene el HTML para el modal de detalles de una mediación específica.
     * @param {number|string} id - ID de la mediación.
     * @returns {Promise} Promesa con el HTML.
     */
    const obtenerHtmlDetalleMediacion = (id) => {
        return new Promise((resolve) => {
            $.ajax({
                url: APP_URL + '/admin/reda/disputas/get-detail-modal/' + id,
                type: 'GET',
                success: (data) => resolve(data),
                error: (x) => {
                    let respuestaServidor = {};
                    try {
                        respuestaServidor = JSON.parse(x.responseText);
                    } catch (e) {
                        respuestaServidor = {};
                    }

                    const mensajeErrorBase = window.RedaAlojamientoJson["Error en el servidor de Torbian"] || 'Error en el servidor de Torbian';
                    const detalleError = respuestaServidor.message ? `<br />${respuestaServidor.message}` : '';

                    let respuesta = {
                        'success': false,
                        'message' : window.RedaAlojamientoJson["Error al cargar el detalle."] || 'Error al cargar el detalle.',
                        'mensaje_usuario': respuestaServidor.mensaje_usuario ?? `${mensajeErrorBase}.${detalleError}`,
                        'respuesta': respuestaServidor.respuesta || '',
                        'code': x.status !== 0 ? x.status : 504,
                    };
                    resolve(respuesta);
                }
            });
        });
    };

    /**
     * Genera e inyecta el menú de pestañas para filtrar mediaciones por estado.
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
                <div class="disputa-tab-item px-3 py-2 me-2 pointer text-center ${isActive}" data-status="${e.id}">
                    <div class="d-flex align-items-center justify-content-center mb-1 status-icon">
                        ${e.icono}
                    </div>
                    <div class="d-flex align-items-center justify-content-center">
                        <span class="text-14 fw-600">${e.nombre}</span>
                        <span class="badge rounded-pill bg-success ms-2 text-10 d-none status-counter" id="counter-${e.id}">${e.contador}</span>
                    </div>
                </div>
            `;
        });

        html += `</div>`;
        header.html(html);
    };

    /**
     * Devuelve los pasos compartidos por la línea de tiempo y el selector.
     * @returns {Array<object>} Pasos con valor, etiqueta, icono y disponibilidad.
     */
    const obtenerPasosMediacion = () => {
        const trans = window.RedaAlojamientoJson || {};
        return [
            { valor: "Caso creado", nombre: trans["Caso creado"] || "Caso creado", icono: 'fas fa-plus', seleccionable: false },
            { valor: "Asignación a agente", nombre: trans["Asignación a agente"] || "Asignación a agente", icono: 'fas fa-user-tie', seleccionable: false },
            { valor: "En revisión", nombre: trans["En revisión"] || "En revisión", icono: 'fas fa-search', seleccionable: true },
            { valor: "Solicitud de información adicional", nombre: trans["Solicitud de información adicional"] || "Solicitud de información adicional", icono: 'fas fa-info-circle', seleccionable: true },
            { valor: "Análisis del caso", nombre: trans["Análisis del caso"] || "Análisis del caso", icono: 'fas fa-balance-scale', seleccionable: true },
            { valor: "Resuelto o escalado", nombre: trans["Resuelto o escalado"] || "Resuelto o escalado", icono: 'fas fa-check-double', seleccionable: true }
        ];
    };

    /**
     * Genera las opciones y selecciona el paso persistido, incluso si está inhabilitado.
     * @param {string|null} pasoActual - Paso recibido del servidor.
     * @returns {string} Opciones del selector.
     */
    const generarOpcionesPasos = (pasoActual) => {
        const pasos = obtenerPasosMediacion();
        const pasoSeleccionado = pasos.find(paso => paso.valor === pasoActual || paso.nombre === pasoActual);
        const trans = window.RedaAlojamientoJson || {};
        let opciones = '';

        if (!pasoSeleccionado) {
            console.warn('REDA Admin: Paso de mediación no reconocido:', pasoActual);
            opciones = `<option value="" selected disabled>${trans["Paso actual no disponible"] || "Paso actual no disponible"}</option>`;
        }

        return opciones + pasos.map(paso =>
            `<option value="${paso.valor}" ${paso.seleccionable ? '' : 'disabled'} ${paso === pasoSeleccionado ? 'selected' : ''}>${paso.nombre}</option>`
        ).join('');
    };

    /**
     * Construye la línea de tiempo identificando el paso en español o traducido.
     * @param {string} pasoActual - Nombre del paso actual del caso.
     * @returns {object} Objeto con el HTML y el índice del paso actual.
     */
    const generarTimelineHtml = (pasoActual) => {
        const pasos = obtenerPasosMediacion();
        const currentIndex = pasos.findIndex(p => p.nombre === pasoActual || p.valor === pasoActual);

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
     * Dibuja la línea de tiempo en el contenedor indicado y hace scroll al paso activo.
     * @param {string} pasoActual - Paso actual de la mediación.
     * @param {string} containerSelector - Selector del contenedor.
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
     * Petición AJAX para asignar un agente a una mediación o tomarla (Admin / Agente).
     * @param {number|string} disputaId - ID de la mediación.
     * @param {number|string|null} agenteId - ID del agente seleccionado (opcional si es rol 2).
     * @returns {Promise} Promesa con la respuesta del servidor.
     */
    const asignarAgenteDisputa = (disputaId, agenteId = null) => {
        return new Promise((resolve) => {
            const postData = {
                disputa_id: disputaId,
                _token: $('meta[name="csrf-token"]').attr('content')
            };
            if (agenteId !== null && agenteId !== undefined) {
                postData.agente_id = agenteId;
            }

            $.ajax({
                url: APP_URL + '/admin/reda/disputas/asignar-agente',
                type: 'POST',
                data: postData,
                success: (data) => resolve(data),
                error: (x) => {
                    let respuestaServidor = {};
                    try {
                        respuestaServidor = JSON.parse(x.responseText);
                    } catch (e) {
                        respuestaServidor = {};
                    }

                    const mensajeErrorBase = window.RedaAlojamientoJson["Error en el servidor de Torbian"] || 'Error en el servidor de Torbian';
                    const detalleError = respuestaServidor.message ? `<br />${respuestaServidor.message}` : '';

                    let respuesta = {
                        'success': false,
                        'message': window.RedaAlojamientoJson["Error al asignar la mediación."] || 'Error al asignar la mediación.',
                        'mensaje_usuario': respuestaServidor.mensaje_usuario ?? `${mensajeErrorBase}.${detalleError}`,
                        'respuesta': respuestaServidor.respuesta || '',
                        'code': x.status !== 0 ? x.status : 504,
                    };
                    resolve(respuesta);
                }
            });
        });
    };

    /**
     * Solicita al servidor el cambio de estado y paso a «En revisión».
     * @param {number|string} disputaId - ID de la mediación.
     * @returns {Promise<object>} Respuesta REDA.
     */
    const ponerMediacionEnRevision = (disputaId) => {
        return new Promise((resolve) => {
            $.ajax({
                url: APP_URL + '/admin/reda/disputas/poner-en-revision',
                type: 'POST',
                data: {
                    disputa_id: disputaId,
                    _token: $('meta[name="csrf-token"]').attr('content')
                },
                success: (data) => resolve(data),
                error: (x) => {
                    const servidor = x.responseJSON || {};
                    const trans = window.RedaAlojamientoJson || {};
                    resolve({
                        success: false,
                        message: servidor.message || (trans["Error al cambiar la mediación a revisión"] || "Error al cambiar la mediación a revisión"),
                        mensaje_usuario: servidor.mensaje_usuario || (trans["No se pudo actualizar la mediación. Intente nuevamente."] || "No se pudo actualizar la mediación. Intente nuevamente."),
                        respuesta: servidor.respuesta || '',
                        code: x.status || 504
                    });
                }
            });
        });
    };

    /**
     * Genera el bloque visual de agente asignado con foto y nombre.
     * @param {object} item - Objeto de la mediación.
     * @param {string} agenteNombre - Nombre del agente.
     * @param {string} agenteFotoUrl - Ruta de la foto del agente.
     * @returns {string} HTML del agente asignado.
     */
    const generarBloqueAgenteAsignadoHtml = (item, agenteNombre, agenteFotoUrl) => {
        const trans = window.RedaAlojamientoJson || {};
        const fotoFinal = getFullUrl(agenteFotoUrl);
        const puedeEditar = (rolAdminActual == 1);
        const disputaId = item ? item.id : '';

        return `
            <div class="d-flex align-items-center mb-3 bloque-agente-${disputaId}">
                <div class="symbol symbol-30px symbol-circle me-2 position-relative">
                    <img src="${fotoFinal}" alt="Agente" class="rounded-circle">
                    <div class="position-absolute reda-status-badge-pos">
                        <div class="bg-white rounded-circle d-flex align-items-center justify-content-center shadow-sm reda-status-badge-icon">
                            <i class="fas fa-user-tie f-10 text-success"></i>
                        </div>
                    </div>
                </div>
                <div class="d-flex flex-column overflow-hidden flex-grow-1">
                    <span class="text-muted text-10 leading-tight">${trans["Agente:"] || "Agente:"}</span>
                    <span class="text-dark fw-600 text-12 text-truncate" title="${agenteNombre}">${agenteNombre}</span>
                </div>
                ${puedeEditar ? `
                    <button type="button" class="btn btn-link btn-sm text-muted p-0 ms-1 btn-cambiar-agente-asignado"
                            data-disputa-id="${disputaId}"
                            title="${trans["Cambiar agente"] || "Cambiar agente"}">
                        <i class="fas fa-edit text-12"></i>
                    </button>
                ` : ''}
            </div>
        `;
    };

    /**
     * Genera la sección del agente: selector para Rol 1, switch para Rol 2,
     * o la foto y nombre si ya está asignado.
     * @param {object} item - Datos de la mediación.
     * @returns {string} HTML de la sección de agente.
     */
    const generarSeccionAgenteHtml = (item) => {
        const trans = window.RedaAlojamientoJson || {};

        // Caso 1: La mediación YA tiene agente asignado -> Mostrar foto de perfil y nombre
        if (item.id_usuario_agente_asignado && item.agente) {
            return generarBloqueAgenteAsignadoHtml(item, item.agente.nombre, item.agente.foto);
        }

        // Caso 2: El usuario admin logueado tiene Rol 1 (Admin) -> Input select con los agentes
        if (rolAdminActual == 1) {
            let opcionesAgentes = `<option value="">-- ${trans["Seleccionar agente..."] || "Seleccionar agente..."} --</option>`;
            if (Array.isArray(agentesDisponibles) && agentesDisponibles.length > 0) {
                agentesDisponibles.forEach(ag => {
                    const rolEtiqueta = ag.rol_nombre ? ` (${ag.rol_nombre})` : '';
                    opcionesAgentes += `<option value="${ag.id}">${ag.nombre}${rolEtiqueta}</option>`;
                });
            }

            return `
                <div class="mb-3 bloque-agente-${item.id}">
                    <div class="d-flex align-items-center mb-1">
                        <span class="text-muted text-10 leading-tight">${trans["Asignar agente:"] || "Asignar agente:"}</span>
                    </div>
                    <div class="input-group input-group-sm">
                        <select class="form-select form-select-sm select-asignar-agente-disputa text-11" data-disputa-id="${item.id}">
                            ${opcionesAgentes}
                        </select>
                    </div>
                </div>
            `;
        }

        // Caso 3: El usuario admin logueado tiene Rol 2 (Atención al usuario) -> Suiche "Tomar mediación"
        if (rolAdminActual == 2) {
            const switchId = `switch_tomar_${item.id}_${Math.random().toString(36).substr(2, 5)}`;
            return `
                <div class="mb-3 bloque-agente-${item.id}">
                    <div class="d-flex align-items-center">
                        <div class="form-check form-switch m-0 d-flex align-items-center">
                            <input class="form-check-input switch-tomar-mediacion cursor-pointer"
                                   type="checkbox"
                                   role="switch"
                                   id="${switchId}"
                                   data-disputa-id="${item.id}"
                                   style="width: 2.2em; height: 1.2em;">
                            <label class="form-check-label ms-2 text-12 fw-600 text-success cursor-pointer" for="${switchId}">
                                ${trans["Tomar mediación"] || "Tomar mediación"}
                            </label>
                        </div>
                    </div>
                </div>
            `;
        }

        // Caso 4: Fallback informativo si no se detecta rol 1 ni 2
        const agenteFoto = `${APP_URL}/public/img/unnamed.png`;
        const agenteNombre = trans["Pendiente de asignación"] || "Pendiente de asignación";
        return `
            <div class="d-flex align-items-center mb-3 bloque-agente-${item.id}">
                <div class="symbol symbol-30px symbol-circle me-2 position-relative">
                    <img src="${agenteFoto}" alt="Agente" class="rounded-circle">
                    <div class="position-absolute reda-status-badge-pos">
                        <div class="bg-white rounded-circle d-flex align-items-center justify-content-center shadow-sm reda-status-badge-icon">
                            <i class="fas fa-user-clock f-10 text-success"></i>
                        </div>
                    </div>
                </div>
                <div class="d-flex flex-column overflow-hidden">
                    <span class="text-muted text-10 leading-tight">${trans["Agente:"] || "Agente:"}</span>
                    <span class="text-muted italic small leading-tight text-12 text-truncate" title="${agenteNombre}">${agenteNombre}</span>
                </div>
            </div>
        `;
    };

    /**
     * Renderiza las fotos y nombres de los involucrados en la mediación (Turista, Anfitrión, Agente).
     * @param {object} item - Datos de la mediación.
     * @returns {string} HTML del bloque de personas.
     */
    const generarBloquePersonasHtml = (item) => {
        const trans = window.RedaAlojamientoJson || {};

        const anfitrionFoto = getFullUrl(item.anfitrion_foto);
        const turistaFoto = getFullUrl(item.turista_foto);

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
                    <div class="symbol symbol-30px symbol-circle me-2">
                        <img src="${anfitrionFoto}" class="rounded-circle">
                    </div>
                    <div class="d-flex flex-column overflow-hidden">
                        <span class="text-muted text-10 leading-tight">${labelAnfitrion}</span>
                        <span class="text-dark text-12 text-truncate" title="${item.anfitrion_nombre}">${item.anfitrion_nombre}</span>
                    </div>
                </div>
                <div class="d-flex align-items-center mb-2">
                    <div class="symbol symbol-30px symbol-circle me-2">
                        <img src="${turistaFoto}" class="rounded-circle">
                    </div>
                    <div class="d-flex flex-column overflow-hidden">
                        <span class="text-muted text-10 leading-tight">${labelTurista}</span>
                        <span class="text-dark text-12 text-truncate" title="${item.turista_nombre}">${item.turista_nombre}</span>
                    </div>
                </div>
                ${generarSeccionAgenteHtml(item)}
                <div class="mt-2 border-top pt-2">
                    <button class="btn btn-outline-success btn-sm w-100 border-0 text-12 btn-ver-mensajes-mediacion"
                            data-booking-id="${item.booking_id}"
                            data-id="${item.id}">
                        <i class="far fa-comments me-1"></i> ${trans["Ver conversación"] || "Ver conversación"}(${item.conteo_mensajes_nuevos ?? 0})
                    </button>
                </div>
            </div>
        `;
    };

    /**
     * Consulta al servidor la lista de mensajes asociados a una reservación/mediación.
     * @param {number|string} bookingId - ID de la reservación.
     * @returns {Promise} Promesa con los mensajes.
     */
    const obtenerMensajesMediacion = (bookingId) => {
        return new Promise((resolve) => {
            $.ajax({
                url: APP_URL + '/admin/reda/disputas/mensajes/' + bookingId,
                type: 'GET',
                success: (data) => resolve(data),
                error: (x) => resolve({ success: false, mensaje_usuario: 'Error al cargar mensajes' })
            });
        });
    };

    /**
     * Envía un nuevo mensaje en nombre del administrador del sistema.
     * @param {number|string} bookingId - ID de la reservación.
     * @param {string} message - Contenido del mensaje.
     * @param {number|string} receiverId - ID del destinatario (0 para difusión).
     * @returns {Promise} Promesa con el resultado del envío.
     */
    const enviarMensajeAdmin = (bookingId, message, receiverId) => {
        return new Promise((resolve) => {
            $.ajax({
                url: APP_URL + '/admin/reda/disputas/mensajes/store',
                type: 'POST',
                data: {
                    booking_id: bookingId,
                    message: message,
                    receiver_id: receiverId,
                    _token: $('meta[name="csrf-token"]').attr('content')
                },
                success: (data) => resolve(data),
                error: (x) => resolve({ success: false, mensaje_usuario: 'Error al enviar mensaje' })
            });
        });
    };

    /**
     * Renderiza burbujas y contenido privado de la mediación autorizado por el servidor.
     * @param {Array} mensajes - Lista de objetos de mensaje.
     * @param {object} booking - Datos de la reserva relacionada.
     * @param {number} currentUserId - ID del usuario administrador actual.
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
            const esMio = (m.sender_type === 'admin' && m.sender_id == currentUserId);
            const claseMe = esMio ? 'me' : '';
            const nombreSender = m.sender_name || (trans["Usuario"] || "Usuario");
            const fotoSender = getFullUrl(m.sender_foto);
            const roleSender = m.sender_role ? m.sender_role : '';

            html += `
                <div class="message-list-admin ${claseMe} d-flex align-items-start mb-3">
                    <div class="symbol symbol-35px symbol-circle flex-shrink-0 shadow-xs">
                        <img src="${fotoSender}" class="rounded-circle shadow-xs border" title="${nombreSender} (${roleSender})">
                    </div>

                    <div class="d-flex flex-column msg-bubble-container">
                        <div class="msg-admin p-2 px-3">
                            <span class="d-block text-10 fw-700 text-uppercase mb-1 opacity-75">${nombreSender} (${roleSender})</span>
                            <p class="m-0 text-13 reda-texto-chat-admin">${$('<div>').text(m.message || '').html()}</p>
                            ${m.informacion_privada_html || ''}
                        </div>
                        <div class="time-admin text-10 mt-1 opacity-50">
                            ${m.created_at_humans || m.created_time || ''}
                            ${esMio ? `<i class="fas ${m.read == 1 ? 'fa-check-double text-primary' : 'fa-check'} ms-1" title="${m.read == 1 ? (window.RedaAlojamientoJson['Leído'] || 'Leído') : (window.RedaAlojamientoJson['Enviado'] || 'Enviado')}"></i>` : ''}
                        </div>
                    </div>
                </div>
            `;
        });
        container.html(html);

        // Función interna para scroll robusto
        const scrollToBottom = () => {
            if (container.length) {
                container.scrollTop(container[0].scrollHeight);
                // Respaldo con JS nativo
                container[0].scrollTop = container[0].scrollHeight;
            }
        };

        // Múltiples intentos para asegurar que el DOM esté listo y el modal visible
        scrollToBottom();
        setTimeout(scrollToBottom, 50);
        setTimeout(scrollToBottom, 200);
        setTimeout(scrollToBottom, 500);
    };

    /**
     * Aplica el zoom y la traslación actual a la imagen del visor mediante CSS transforms.
     */
    const applyZoom = () => {
        const img = $('#media-viewer-img');
        const container = $('#media-content-container');
        if (!img.length) return;

        if (currentZoom <= 1) {
            currentZoom = 1;
            translateX = 0;
            translateY = 0;
        }

        // Limitar la traslación para que la imagen no se salga totalmente del contenedor (Opcional, pero recomendado)
        // Por ahora permitimos movimiento libre para máxima flexibilidad, como pidió el usuario.

        img.css({
            'transform': `translate(${translateX}px, ${translateY}px) scale(${currentZoom})`,
            'transition': isDragging ? 'none' : 'transform 0.2s ease-out'
        });

        if (currentZoom > 1) {
            img.addClass('zoom-active');
            img.css('cursor', isDragging ? 'grabbing' : 'grab');
        } else {
            img.removeClass('zoom-active');
            img.css('cursor', 'default');
        }
    };

    /**
     * Abre imágenes o PDF y conserva el historial y la posición al cerrar o usar Atrás.
     * @param {string} url - URL del recurso.
     * @param {string} nombre - Nombre del archivo.
     * @param {boolean} esImagen - Indica si el recurso es una imagen.
     * @param {HTMLElement} origen - Elemento desde el que se abre el visor.
     */
    const abrirMediaViewer = (url, nombre, esImagen, origen) => {
        const fullUrl = getFullUrl(url);
        const container = $('#media-content-container');
        const title = $('#media-viewer-title');
        let modalElement = document.getElementById('modal-media-viewer-reda');
        const trans = window.RedaAlojamientoJson || {};

        if (!modalElement) {
            console.error('No se encontró el visor de archivos de mediación.');
            return;
        }

        const posicionPagina = { x: window.scrollX, y: window.scrollY };
        const posicionesContenedores = $(origen).parents().map(function () {
            return { elemento: this, arriba: this.scrollTop, izquierda: this.scrollLeft };
        }).get();
        visorMediosActivo = true;

        currentZoom = 1;
        translateX = 0;
        translateY = 0;
        isDragging = false;
        
        container.html('<div class="spinner-border text-light" role="status"></div>');
        title.text(nombre);

        // Resetear estilos base del contenedor
        container.css({
            'display': 'flex',
            'align-items': 'center',
            'justify-content': 'center',
            'padding': '0',
            'overflow': 'hidden'
        });

        const bsModal = bootstrap.Modal.getOrCreateInstance(modalElement);
        bsModal.show();

        // --- GESTIÓN ROBUSTA DEL BOTÓN ATRÁS (MÓVIL) ---
        // Inyectamos un estado en el historial JUSTO AL ABRIR para interceptar el botón atrás físico
        const modalIdState = 'viewer_' + Date.now();
        if (window.history && window.history.pushState) {
            window.history.pushState({ modal_open: modalIdState }, '');
        }

        const handleHistoryChange = (e) => {
            // Si el usuario presiona atrás y el estado ya no es el de nuestro modal, lo cerramos
            if (bsModal) {
                bsModal.hide();
            }
        };

        window.addEventListener('popstate', handleHistoryChange, { once: true });

        // Limpieza total al cerrar el modal
        $(modalElement).one('hidden.bs.modal', function () {
            window.removeEventListener('popstate', handleHistoryChange);
            // Si el cierre fue manual (botón X), limpiamos el estado del historial para no romper la navegación posterior
            if (window.history.state && window.history.state.modal_open === modalIdState) {
                window.history.back();
            }
            container.html(''); // Destruir iframe o imagen para liberar memoria
            posicionesContenedores.forEach(posicion => {
                posicion.elemento.scrollTop = posicion.arriba;
                posicion.elemento.scrollLeft = posicion.izquierda;
            });
            window.scrollTo(posicionPagina.x, posicionPagina.y);
            if (origen?.isConnected) origen.focus({ preventScroll: true });
            requestAnimationFrame(() => { visorMediosActivo = false; });
        });
        // ----------------------------------------------

        const esPDF = esArchivoPDF(nombre) || esArchivoPDF(fullUrl);

        // Ocultar controles de zoom por defecto (Reset)
        $('.zoom-controls').addClass('d-none').removeClass('d-md-flex');

        if (esImagen) {
            // Estilo con padding para que la imagen no toque los bordes inicialmente
            container.css('padding', '1.5rem');
            
            const img = new Image();
            img.onload = () => {
                container.html(`<img src="${fullUrl}" id="media-viewer-img" class="img-fluid" style="touch-action: none; will-change: transform;">`);
                $('.zoom-controls').addClass('d-none').addClass('d-md-flex');
                applyZoom();

                const $img = $('#media-viewer-img');
                const imgEl = $img[0];

                // Desktop drag
                $img.on('mousedown', function(e) {
                    if (currentZoom > 1) {
                        isDragging = true;
                        lastMouseX = e.pageX;
                        lastMouseY = e.pageY;
                        applyZoom();
                        e.preventDefault();
                    }
                });

                // Mobile touch events (Pinch-to-zoom & Panning)
                let initialDist = 0;
                let initialScale = 1;

                imgEl.addEventListener('touchstart', (e) => {
                    if (e.touches.length === 1) {
                        isDragging = true;
                        const touch = e.touches[0];
                        lastMouseX = touch.pageX;
                        lastMouseY = touch.pageY;
                    } else if (e.touches.length === 2) {
                        isDragging = false;
                        initialDist = Math.hypot(
                            e.touches[0].pageX - e.touches[1].pageX,
                            e.touches[0].pageY - e.touches[1].pageY
                        );
                        initialScale = currentZoom;
                    }
                }, { passive: false });

                imgEl.addEventListener('touchmove', (e) => {
                    if (e.touches.length === 1 && isDragging && currentZoom > 1) {
                        const touch = e.touches[0];
                        const deltaX = touch.pageX - lastMouseX;
                        const deltaY = touch.pageY - lastMouseY;
                        
                        translateX += deltaX;
                        translateY += deltaY;
                        
                        lastMouseX = touch.pageX;
                        lastMouseY = touch.pageY;
                        
                        applyZoom();
                        e.preventDefault();
                    } else if (e.touches.length === 2) {
                        const dist = Math.hypot(
                            e.touches[0].pageX - e.touches[1].pageX,
                            e.touches[0].pageY - e.touches[1].pageY
                        );
                        const delta = dist / initialDist;
                        currentZoom = Math.min(Math.max(initialScale * delta, 1), maxZoom);
                        
                        // Si regresamos a zoom 1, reseteamos posición
                        if (currentZoom <= 1) {
                            translateX = 0;
                            translateY = 0;
                        }
                        
                        applyZoom();
                        e.preventDefault();
                    }
                }, { passive: false });

                imgEl.addEventListener('touchend', () => {
                    isDragging = false;
                    applyZoom();
                });
            };
            img.onerror = () => {
                container.html(`<p class="text-white">${trans["Error al cargar la imagen"] || "Error al cargar la imagen"}</p>`);
            };
            img.src = fullUrl;
        } else if (esPDF) {
            // Para PDF eliminamos el centrado flex y padding para que el iframe sea "nativo" al modal
            container.css({
                'display': 'block',
                'padding': '0'
            });
            // Importante: No usar target="_blank" en ninguna parte del flujo para PDF
            container.html(`<iframe src="${fullUrl}" width="100%" height="100%" style="border: none; background: white; min-height: 80vh; display: block;"></iframe>`);
        } else {
            container.html(`<p class="text-white">${trans["Archivo no soportado"] || "Archivo no soportado"}</p>`);
        }
    };

    /**
     * Prepara el chat y sus respuestas rápidas para una mediación, sin precargar mensajes.
     * @param {number|string} bookingId - ID de la reservación.
     * @param {number|string} disputaId - ID de la mediación.
     */
    const abrirMensajesMediacion = async (bookingId, disputaId) => {
        const modalElement = document.getElementById('modal-mensajes-mediacion-reda');
        const container = $('#reda-mensajes-container');
        const trans = window.RedaAlojamientoJson || {};

        // Reset UI
        container.html('<div class="text-center py-5"><div class="spinner-border text-success" role="status"></div></div>');
        $('#btn-enviar-mensaje-admin').attr('data-booking-id', bookingId);
        $('#input-mensaje-admin').val('');
        const $respuestas = $('#reda-respuestas-rapidas');
        $respuestas.empty().append($('<option value=""></option>').text(trans["Seleccione una respuesta rápida"] || "Seleccione una respuesta rápida")).prop('disabled', true);

        const bsModal = new bootstrap.Modal(modalElement, { focus: false });
        bsModal.show();

        const data = await obtenerMensajesMediacion(bookingId);
        if (String($('#btn-enviar-mensaje-admin').attr('data-booking-id')) !== String(bookingId)) return;
        if (data.success) {
            const b = data.respuesta.booking;
            data.respuesta.respuestas_rapidas.forEach((opcion) => {
                $respuestas.append($('<option></option>').val(String(opcion.id)).text(opcion.nombre).data('texto', opcion.texto));
            });
            if (!data.respuesta.respuestas_rapidas.length) {
                $respuestas.find('option:first').text(trans["No hay respuestas rápidas configuradas"] || "No hay respuestas rápidas configuradas");
            }
            $respuestas.prop('disabled', data.respuesta.respuestas_rapidas.length === 0);

            // Configurar receptores en el dropdown
            $('#send-to-turista').attr('data-id', b.user_id);
            $('#label-send-turista').text(`${trans["Turista"] || "Turista"}: ${b.users.first_name}`);

            $('#send-to-anfitrion').attr('data-id', b.host_id);
            $('#label-send-anfitrion').text(`${trans["Anfitrión"] || "Anfitrión"}: ${b.host.first_name}`);

            renderizarMensajes(data.respuesta.messages, b, data.respuesta.current_user_id);
        } else {
            container.html(`<div class="alert alert-danger">${data.mensaje_usuario}</div>`);
        }
    };

    /**
     * Genera el listado de adjuntos y permite abrir imágenes o PDF privados autenticados.
     * @param {Array} adjuntos - Lista de adjuntos.
     * @returns {string} HTML de la lista.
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
                        <div class="me-2 bg-light-soft rounded d-flex align-items-center justify-content-center reda-adjunto-icon-box">
                            <i class="${icon} text-success text-10"></i>
                        </div>
                        <span class="text-11 text-dark text-truncate" title="${nombreSeguro}">${nombreSeguro}</span>
                    </div>
                `;
            } else {
                html += `
                    <a href="${fullFileUrl}" target="_blank" class="list-group-item list-group-item-action py-2 px-0 d-flex align-items-center border-0 bg-transparent">
                        <div class="me-2 bg-light-soft rounded d-flex align-items-center justify-content-center reda-adjunto-icon-box">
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
     * Renderiza estado, ID y motivo en la cabecera de escritorio o móvil.
     * @param {object} item - Datos de la mediación.
     * @param {string} containerSelector - Selector del contenedor.
     */
    const renderizarCabeceraMediacion = (item, containerSelector) => {
        const container = $(containerSelector);
        if (!container.length) return;
        const badgeClass = getStatusBadgeClass(item.estado);
        const statusText = formatStatusText(item.estado);

        let html = `
            <div class="mediacion-cabecera-principal mb-2">
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                    <span class="badge ${badgeClass} fw-600 py-2 px-3 text-12 shadow-sm">${statusText}</span>
                    <span class="text-muted fw-600 text-14">ID: #${item.id}</span>
                </div>
                <h5 class="fw-600 text-dark text-20 mb-0 reda-motivo-clamped cursor-pointer reda-expandible" title="${item.motivo}">${item.motivo}</h5>
                <div class="mt-2">
                    <p class="text-12 text-muted mb-0 reda-property-name-clamped cursor-pointer reda-expandible" title="${item.propiedad_nombre}">
                        <i class="fas fa-home me-1"></i>${item.propiedad_nombre}
                    </p>
                </div>
            </div>
        `;
        container.html(html);

        // Mostrar el card contenedor si estaba oculto
        if (containerSelector === '#disputas-header-content') {
            $('#disputas-cabecera-lateral').removeClass('d-none');
        }
    };

    /**
     * Renderiza los detalles de la reservación (Fechas, Propiedad, Huéspedes) en el panel lateral.
     * @param {object} item - Datos de la mediación.
     * @param {string} containerSelector - Selector del contenedor.
     */
    const renderizarReservacionMediacion = (item, containerSelector) => {
        const container = $(containerSelector);
        if (!container.length) return;
        const trans = window.RedaAlojamientoJson || {};

        let html = `
            <div class="reservacion-detalle-sidebar">
                <div class="d-flex align-items-center mb-3">
                    <div class="me-3">
                        <img src="${getFullUrl(item.propiedad_foto)}" class="rounded border object-fit-cover reda-reservacion-thumb reda-reservacion-thumb-size">
                    </div>
                    <div class="overflow-hidden">
                        <h6 class="text-13 fw-700 text-dark mb-0 text-truncate" title="${item.propiedad_nombre}">${item.propiedad_nombre}</h6>
                        <p class="text-11 text-muted mb-0 text-truncate"><i class="fas fa-map-marker-alt me-1"></i>${item.propiedad_ubicacion}</p>
                    </div>
                </div>

                <div class="row g-0 border-top pt-3">
                    <div class="col-6 border-end pe-2">
                        <span class="text-muted text-10 d-block text-uppercase letter-spacing-1">${trans["Llegada"] || "Llegada"}</span>
                        <span class="text-12 fw-600 text-dark">${item.booking_start_date}</span>
                    </div>
                    <div class="col-6 ps-2">
                        <span class="text-muted text-10 d-block text-uppercase letter-spacing-1">${trans["Salida"] || "Salida"}</span>
                        <span class="text-12 fw-600 text-dark">${item.booking_end_date}</span>
                    </div>
                </div>

                <div class="mt-3 pt-2 border-top">
                    <div class="d-flex justify-content-between">
                        <span class="text-muted text-11">${trans["Huéspedes"] || "Huéspedes"}</span>
                        <span class="text-11 fw-600 text-dark">${item.booking_guest}</span>
                    </div>
                </div>
            </div>
        `;
        container.html(html);

        // Mostrar el card si estaba oculto
        if (containerSelector === '#disputas-reservacion-content') {
            $('#disputas-reservacion-sidebar').removeClass('d-none');
        }
    };

    /**
     * Renderiza la información complementaria y el historial abreviado después de las personas.
     * @param {object} item - Datos de la mediación.
     * @param {string} containerSelector - Selector del contenedor.
     */
    const renderizarResumenMediacion = (item, containerSelector) => {
        const container = $(containerSelector);
        if (!container.length) return;
        const trans = window.RedaAlojamientoJson || {};

        // Prioridad con color
        let prioridadHtml = '';
        if (item.prioridad) {
            let colorClass = 'text-info';
            if (item.prioridad === 'Alta') colorClass = 'text-danger';
            else if (item.prioridad === 'Media') colorClass = 'text-warning';
            prioridadHtml = `<span class="${colorClass}">${item.prioridad}</span>`;
        }

        let html = `
            <div class="mediacion-resumen-detalle">
                <!-- Sección de detalle (Visible por defecto) -->
                <div class="detalles-extra-collapsible mb-0" id="detalles-extra-${item.id}">
                    <div class="pt-1">
                        <div class="d-flex justify-content-between mb-2">
                            <span class="text-muted small">${trans["Prioridad"] || "Prioridad"}</span>
                            ${prioridadHtml}
                        </div>
                        <div class="d-flex justify-content-between mb-2 align-items-center">
                            <span class="text-muted small">${trans["Actualizado"] || "Actualizado"}</span>
                            <span class="text-muted small">${item.actualizado_hace}</span>
                        </div>
                        <div class="d-flex justify-content-between mb-2 align-items-center">
                            <span class="text-muted small">${trans["Creado el"] || "Creado el"}</span>
                            <span class="text-muted small">${item.fecha_apertura}</span>
                        </div>
                    </div>

                    <div class="mb-3 mt-3">
                        <span class="text-muted small d-block mb-1">${trans["Descripción"] || "Descripción"}</span>
                        <div class="bg-light rounded p-3">
                            <div class="text-13 text-muted reda-mediation-desc-clamped cursor-pointer reda-expandible">
                                ${item.descripcion || "<i>" + (trans["Sin descripción"] || "Sin descripción") + "</i>"}
                            </div>
                        </div>
                    </div>

                    <div class="mt-4 pt-3 border-top bg-light-soft p-3 rounded border">
                        <h6 class="text-12 fw-700 mb-3 text-muted text-uppercase letter-spacing-1">${trans["Personas relacionadas"] || "Personas relacionadas"}</h6>
                        ${generarBloquePersonasHtml(item)}
                    </div>

                    <div class="mb-3 mt-4">
                        <h6 class="text-12 fw-700 mb-2 text-muted text-uppercase letter-spacing-1">${trans["Historial"] || "Historial"}</h6>
                        <div class="reda-historial-mediacion" data-disputa="${item.id}">
                            <div class="d-flex flex-wrap gap-1 mb-3" role="tablist">
                                <button type="button" class="btn btn-sm btn-outline-secondary reda-historial-tab active" data-persona="soporte">${trans["Soporte técnico"] || "Soporte técnico"}</button>
                                <button type="button" class="btn btn-sm btn-outline-secondary reda-historial-tab" data-persona="anfitrion">${trans["Anfitrión"] || "Anfitrión"}</button>
                                <button type="button" class="btn btn-sm btn-outline-secondary reda-historial-tab" data-persona="huesped">${trans["Huésped"] || "Huésped"}</button>
                            </div>
                            <div class="reda-historial-elementos reda-historial-compacto" aria-live="polite">
                                <p class="small text-muted">${trans["Cargando historial..."] || "Cargando historial..."}</p>
                            </div>
                            <button type="button" class="btn btn-link btn-sm px-0 reda-historial-expandir" aria-expanded="false">${trans["Ver más"] || "Ver más"}</button>
                            <div class="align-items-center justify-content-between mt-2 reda-historial-controles d-none">
                                <button type="button" class="btn btn-sm btn-outline-secondary reda-historial-anterior" disabled>${trans["Anterior"] || "Anterior"}</button>
                                <span class="small reda-historial-pagina"></span>
                                <button type="button" class="btn btn-sm btn-outline-secondary reda-historial-siguiente" disabled>${trans["Siguiente"] || "Siguiente"}</button>
                            </div>
                        </div>
                    </div>

                </div>
            </div>
        `;
        container.html(html);
        cargarHistorialMediacion(item.id, 'soporte', 1, container.find('.reda-historial-mediacion'));
    };

    /** Carga una página del historial y enlaza imágenes y PDF al visor sin abandonar la mediación. */
    const cargarHistorialMediacion = async (id, persona, pagina, $historial) => {
        const trans = window.RedaAlojamientoJson || {};
        const $contenido = $historial.find('.reda-historial-elementos');
        $contenido.html(`<p class="small text-muted">${trans["Cargando historial..."] || "Cargando historial..."}</p>`);
        window.RedaNotificaciones.esperar();
        try {
            const resultado = await $.ajax({
                url: APP_URL + '/admin/reda/disputas/informacion-adicional/' + id + '/historial',
                type: 'GET',
                data: { persona, page: pagina }
            });
            if (!$historial.length || String($historial.data('disputa')) !== String(id)
                || $historial.find('.reda-historial-tab.active').data('persona') !== persona) {
                window.RedaNotificaciones.ocultar();
                return;
            }
            const datos = resultado.respuesta;
            $contenido.empty();
            if (!datos.elementos.length) {
                $('<p class="small text-muted"></p>').text(trans["No hay eventos para mostrar."] || "No hay eventos para mostrar.").appendTo($contenido);
            }
            datos.elementos.forEach(evento => {
                const $tarjeta = $('<article class="reda-historial-evento border rounded p-2 mb-2"></article>').appendTo($contenido);
                $('<strong class="d-block"></strong>').text(evento.titulo || '').appendTo($tarjeta);
                const subtitulo = [evento.actor, evento.fecha].filter(Boolean).join(' · ');
                $('<small class="d-block text-muted mb-2"></small>').text(subtitulo).appendTo($tarjeta);
                if (evento.destinatarios?.length) {
                    $('<small class="d-block mb-1"></small>').text((trans["Destinatarios"] || "Destinatarios") + ': ' + evento.destinatarios.join(', ')).appendTo($tarjeta);
                }
                if (evento.texto) {
                    $('<p class="reda-historial-texto mb-2"></p>').text(evento.texto).appendTo($tarjeta);
                }
                (evento.archivos || []).forEach(archivo => {
                    const nombre = archivo.nombre || (trans["Ver archivo"] || "Ver archivo");
                    const $enlace = $('<a class="d-block text-truncate" target="_blank" rel="noopener noreferrer"></a>')
                        .attr('href', archivo.url).text(nombre).appendTo($tarjeta);
                    if (archivo.es_imagen || esArchivoPDF(archivo.nombre) || esArchivoPDF(archivo.url)) {
                        $enlace.addClass('reda-viewer-trigger')
                            .attr('data-url', archivo.url)
                            .attr('data-nombre', nombre)
                            .attr('data-es-imagen', archivo.es_imagen ? 'true' : 'false');
                    }
                });
            });
            $historial.find('.reda-historial-pagina').text(datos.pagina + ' / ' + datos.ultima_pagina);
            $historial.find('.reda-historial-anterior').prop('disabled', datos.pagina <= 1).data('pagina', datos.pagina - 1);
            $historial.find('.reda-historial-siguiente').prop('disabled', datos.pagina >= datos.ultima_pagina).data('pagina', datos.pagina + 1);
            window.RedaNotificaciones.ocultar();
        } catch (error) {
            $contenido.empty();
            $('<p class="small text-danger"></p>')
                .text(error.responseJSON?.mensaje_usuario || (trans["No se pudo cargar el historial."] || "No se pudo cargar el historial."))
                .appendTo($contenido);
            window.RedaNotificaciones.ocultar();
        }
    };

    /**
     * Inicializa un observador de intersección para móvil, detectando el caso en el centro de la pantalla.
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

    /**
     * Gestiona el estado de selección de una mediación y actualiza todas las vistas relacionadas.
     * @param {number|string} id - ID de la mediación seleccionada.
     * @param {boolean} conScroll - Si debe desplazarse hacia la tarjeta (Móvil).
     */
    const seleccionarMediacion = (id, conScroll = false) => {
        if (mediacionSeleccionadaId == id && !conScroll) return;

        mediacionSeleccionadaId = id;
        const item = mediacionesCargadas.find(m => m.id == id);
        if (!item) return;

        // 1. Resaltar la tarjeta visualmente
        $('.card-mediacion').removeClass('active-mediacion');
        const activeCard = $(`.card-mediacion[data-id="${id}"]`);
        activeCard.addClass('active-mediacion');

        // 2. Actualizar Secciones Laterales (Solo en Escritorio >= 768px)
        if (window.innerWidth >= 768) {
            renderizarCabeceraMediacion(item, '#disputas-header-content');
            renderizarTimeline(item.paso_actual, '#reda-timeline-container');
            renderizarReservacionMediacion(item, '#disputas-reservacion-content');
            renderizarResumenMediacion(item, '#disputas-info-extra-content');
        }

        // 3. Preparar UI Móvil (Tab de Ver Detalle)
        const trans = window.RedaAlojamientoJson || {};

        // Limpiar estados previos en móvil: ocultamos todos los toggles y contenidos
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

        // NO EXPANDIR AUTOMÁTICAMENTE (Requerimiento del usuario)

        // Desplazamiento suave si es por interacción manual
        if (conScroll && window.innerWidth < 768) {
            const element = document.querySelector(`.container-mediacion[data-id="${id}"]`);
            if (element) {
                element.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
        }
    };

    /**
     * Renderiza tarjetas con el paso actual, solicitudes, correos pendientes y actualización en escritorio.
     * @param {Array} items - Colección de objetos de mediación.
     */
    const renderizarLista = (items) => {
        const container = $('#disputas-list-container');
        const trans = window.RedaAlojamientoJson || {};

        if (!items || !items.length) {
            container.html(`
                <div class="row justify-content-center w-100 p-4 mt-4">
                    <div class="text-center w-100">
                        <img src="${APP_URL}/public/img/unnamed.png" class="img-fluid reda-img-empty-state" alt="No encontrado">
                        <p class="text-center mt-3">${trans["No se encontraron mediaciones."] || "No se encontraron mediaciones."}</p>
                    </div>
                </div>
            `);
            return;
        }

        let html = '<div class="row mt-4">';
        const etiquetaSelector = trans["Seleccionar paso de mediación"] || "Seleccionar paso de mediación";
        items.forEach(item => {
            // Prioridad con color
            let prioridadHtml = '';
            if (item.prioridad) {
                let colorClass = 'text-info';
                if (item.prioridad === 'Alta') colorClass = 'text-danger';
                else if (item.prioridad === 'Media') colorClass = 'text-warning';
                prioridadHtml = `<span class="${colorClass}">${item.prioridad}</span>`;
            }

            const badgeClass = getStatusBadgeClass(item.estado);
            const statusText = formatStatusText(item.estado);
            const actualizacionHtml = `<i class="far fa-clock me-1"></i> ${trans["Actualizado"] || "Actualizado"} <span class="text-dark">${item.actualizado_hace}</span>`;
            const opcionesPasos = generarOpcionesPasos(item.paso_actual);

            html += `
                <div class="col-md-12 px-3 mb-4 container-mediacion" data-id="${item.id}">
                    <div class="card border rounded-3 card-mediacion pointer shadow-sm-hover" data-id="${item.id}">
                        <div class="card-body p-0">
                            <div class="row m-0 g-0">
                                <div class="col-md-4 p-0">
                                    <div class="img-container h-100 bg-light d-flex align-items-center justify-content-center border-end">
                                        <img src="${item.propiedad_foto}"
                                             class="img-fluid w-100 h-100 object-fit-cover rounded-start img-min-150 reda-propiedad-foto-max"
                                             alt="Propiedad">
                                    </div>
                                </div>

                                <div class="col-md-4 p-4 border-end">
                                    <div class="mb-2 d-flex flex-wrap justify-content-between align-items-center gap-2">
                                        <span class="badge ${badgeClass}">${statusText}</span>
                                        <span class="text-muted small fw-600">ID: #${item.id}</span>
                                    </div>
                                    <h5 class="text-18 fw-600 text-color mb-1 reda-motivo-clamped cursor-pointer reda-expandible"
                                        title="${item.motivo}">
                                        ${item.motivo}
                                    </h5>

                                    <div class="mt-2">
                                        <label class="text-muted text-12 mb-1 reda-etiqueta-paso" for="paso-mediacion-${item.id}">${trans["Paso actual:"] || "Paso actual:"}</label>
                                        <select id="paso-mediacion-${item.id}" class="form-select form-select-sm reda-select-paso-mediacion" aria-label="${etiquetaSelector} #${item.id}" data-disputa-id="${item.id}">
                                            ${opcionesPasos}
                                        </select>
                                        ${Number(item.cantidad_solicitudes_informacion) > 0 && Number(item.id_usuario_agente_asignado) === Number(adminIdActual) ? `
                                            <button type="button" class="btn btn-link btn-sm p-0 mt-1 reda-solicitar-mas" data-id="${item.id}">${trans["Solicitar más información"] || "Solicitar más información"}</button>
                                        ` : ''}
                                        ${item.correos_informacion_pendientes && Number(item.id_usuario_agente_asignado) === Number(adminIdActual) ? `
                                            <div><button type="button" class="btn btn-link btn-sm p-0 mt-1 reda-reintentar-correos" data-id="${item.id}">${trans["Reintentar correos pendientes"] || "Reintentar correos pendientes"} (${Number(item.correos_informacion_pendientes)})</button></div>
                                        ` : ''}
                                    </div>

                                    <div class="mt-2 mb-3">
                                        <p class="text-12 text-muted mb-0 reda-property-name-clamped cursor-pointer reda-expandible" title="${item.propiedad_nombre}">
                                            <i class="fas fa-home me-1"></i>${item.propiedad_nombre}
                                        </p>
                                    </div>

                                    ${item.prioridad ? `
                                        <div class="text-muted small mb-1">
                                            <i class="fas fa-exclamation-circle me-1"></i> ${trans["Prioridad"] || "Prioridad"}: ${prioridadHtml}
                                        </div>
                                    ` : ''}

                                    <div class="d-md-none mt-3">
                                        <div class="text-muted small">
                                            ${actualizacionHtml}
                                        </div>
                                    </div>
                                </div>

                                <div class="col-md-4 p-4 d-flex flex-column justify-content-center justify-content-md-start bg-light-soft">
                                    <div class="d-none d-md-block text-muted small mb-3">
                                        ${actualizacionHtml}
                                    </div>
                                    ${generarBloquePersonasHtml(item)}
                                </div>
                            </div>

                            <!-- Mobile Detail Section (Inside Card Body) -->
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
                                        <h6 class="fw-600 mb-3 text-14 border-bottom pb-2">${trans["Detalle"] || "Detalle"}</h6>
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

    /**
     * Carga las mediaciones filtradas por estatus y página, gestionando spinners de espera.
     * @param {string} estatus - Estado por el cual filtrar.
     * @param {number} pagina - Página a cargar.
     * @param {number|string|null} mostrarId - Mediación a localizar y seleccionar.
     */
    const cargarMediaciones = async (estatus, pagina = 1, mostrarId = null) => {
        const trans = window.RedaAlojamientoJson || {};

        // 1. Mostrar spinner inline en el contenedor principal para carga fluida
        $('#disputas-list-container').html(`
            <div class="text-center py-5">
                <div class="spinner-border text-success" role="status">
                    <span class="visually-hidden">${trans["Cargando..."] || "Cargando..."}</span>
                </div>
                <p class="text-muted mt-2">${trans["Cargando mediaciones..."] || "Cargando mediaciones..."}</p>
            </div>
        `);

        // 2. Ocultar inmediatamente cualquier modal de espera residual del clic del menú lateral
        if (window.RedaNotificaciones && typeof window.RedaNotificaciones.ocultar === 'function') {
            window.RedaNotificaciones.ocultar();
        }

        try {
            const data = await obtenerMediacionesPaginadas(estatus, pagina, mostrarId);

            if (data.success) {
                if (data.respuesta.agentes && Array.isArray(data.respuesta.agentes)) {
                    agentesDisponibles = data.respuesta.agentes;
                }
                if (data.respuesta.rol_admin !== undefined && data.respuesta.rol_admin !== null) {
                    rolAdminActual = Number(data.respuesta.rol_admin);
                }
                if (data.respuesta.admin_id !== undefined && data.respuesta.admin_id !== null) {
                    adminIdActual = Number(data.respuesta.admin_id);
                }

                mediacionSeleccionadaId = null; // Reset selection state for new results
                mediacionesCargadas = data.respuesta.data;
                renderizarLista(mediacionesCargadas);
                if ($('#disputas-pagination-container').length) {
                    $('#disputas-pagination-container').html(data.respuesta.pagination);
                }

                // Seleccionar la primera mediación por defecto
                if (mediacionesCargadas.length > 0) {
                    const objetivo = mostrarId === null ? null : mediacionesCargadas.find(m => m.id == mostrarId);
                    if (mostrarId !== null && !objetivo) {
                        $('#disputas-list-container').prepend($('<div class="alert alert-warning mt-3"></div>').text(
                            trans["La mediación actualizada no está disponible en esta página. Actualice el listado."] || "La mediación actualizada no está disponible en esta página. Actualice el listado."
                        ));
                    }
                    const seleccion = objetivo || mediacionesCargadas[0];
                    seleccionarMediacion(seleccion.id, false);
                } else {
                    $('#disputas-cabecera-lateral').addClass('d-none');
                    $('#reda-timeline-container').html(`<p class="text-center text-muted small w-100">${trans["Selecciona una mediación para ver su progreso."] || "Selecciona una mediación para ver su progreso."}</p>`);
                    $('#disputas-reservacion-sidebar').addClass('d-none');
                    $('#disputas-info-extra-content').html(`<p class="text-14 text-muted">${trans["Aquí aparecerá información relevante sobre el estado general de tus mediaciones."] || "Aquí aparecerá información relevante sobre el estado general de tus mediaciones."}</p>`);
                    if (mostrarId !== null) {
                        $('#disputas-list-container').prepend($('<div class="alert alert-warning mt-3"></div>').text(
                            trans["La mediación actualizada no está disponible en esta página. Actualice el listado."] || "La mediación actualizada no está disponible en esta página. Actualice el listado."
                        ));
                    }
                }
            } else {
                $('#disputas-list-container').html(`
                    <div class="alert alert-danger mt-4">
                        ${data.mensaje_usuario}
                    </div>
                `);
            }
        } catch (error) {
            console.error('Error al cargar mediaciones:', error);
            $('#disputas-list-container').html(`
                <div class="alert alert-danger mt-4">
                    ${trans["Error al cargar las mediaciones. Intente de nuevo."] || "Error al cargar las mediaciones. Intente de nuevo."}
                </div>
            `);
        } finally {
            if (window.RedaNotificaciones && typeof window.RedaNotificaciones.ocultar === 'function') {
                window.RedaNotificaciones.ocultar();
            }
        }
    };

    /**
     * Carga y muestra el modal con el detalle técnico y administrativo de la mediación.
     * @param {number|string} id - ID de la mediación.
     */
    const abrirDetalleMediacion = async (id) => {
        if (window.RedaNotificaciones && typeof window.RedaNotificaciones.esperar === 'function') {
            window.RedaNotificaciones.esperar();
        }

        const data = await obtenerHtmlDetalleMediacion(id);

        // Primero ocultamos el de espera para limpiar backdrops
        if (window.RedaNotificaciones && typeof window.RedaNotificaciones.ocultar === 'function') {
            window.RedaNotificaciones.ocultar();
        }

        if (data.success) {
            // Pequeño delay para que Bootstrap limpie el body antes de abrir el nuevo modal
            setTimeout(() => {
                // Remover modal previo si existe
                $('#modal-detalle-mediacion-reda').remove();
                $('body').append(data.respuesta);

                // Inicializar modal con la API de Bootstrap 5
                const modalElement = document.getElementById('modal-detalle-mediacion-reda');
                if (modalElement && window.bootstrap) {
                    const bsModal = new bootstrap.Modal(modalElement);
                    bsModal.show();
                }
            }, 150);
        } else {
            alert(data.mensaje_usuario);
        }
    };

    $(function() {
        if ($(containerId).length) {
            
            // 1. VISOR DE MEDIOS - REGISTRO (Prioridad Alta)
            $(document).on('click', '.reda-viewer-trigger', function(e) {
                e.stopImmediatePropagation();
                e.preventDefault();
                
                const $this = $(this);
                const url = $this.data('url') || $this.attr('data-url');
                const nombre = $this.data('nombre') || $this.attr('data-nombre');
                const esImagenAttr = $this.data('es-imagen') || $this.attr('data-es-imagen');
                const esImagen = esImagenAttr === 'true' || esImagenAttr === '1' || esImagenAttr === true || esImagenAttr === 1;
                
                abrirMediaViewer(url, nombre, esImagen, this);
            });

            inyectarPestanasEstatus();

            // Ajustar título si no es super admin
            if (window.RedaAdminAccess && !window.RedaAdminAccess.isFullAdmin) {
                const trans = window.RedaAlojamientoJson || {};
                $('.content-header h1').text(trans["Mis Mediaciones"] || "Mis Mediaciones");
            }

            // Manejo de clicks en las pestañas
            $(document).on('click', '.disputa-tab-item', function() {
                const item = $(this);
                if (item.hasClass('active')) return;

                $('.disputa-tab-item').removeClass('active');
                item.addClass('active');

                const status = item.attr('data-status');
                cargarMediaciones(status);
            });

            /** Abre el formulario, ajusta el campo al seleccionar una plantilla y administra adjuntos. */
            const abrirSolicitudInformacion = (item) => {
                const trans = window.RedaAlojamientoJson || {};
                if (!item.id_usuario_agente_asignado || Number(item.id_usuario_agente_asignado) !== Number(adminIdActual)) {
                    $(`#paso-mediacion-${item.id}`).html(generarOpcionesPasos(item.paso_actual));
                    window.RedaNotificaciones.notificar(trans["Información"] || "Información",
                        trans["Solo el agente asignado puede solicitar información adicional."] || "Solo el agente asignado puede solicitar información adicional.", 'info');
                    return;
                }
                const nombreDemandante = Number(item.id_usuario_inicial) === Number(item.id_usuario_turista) ? item.turista_nombre : item.anfitrion_nombre;
                const nombreDemandado = Number(item.id_usuario_inicial) === Number(item.id_usuario_turista) ? item.anfitrion_nombre : item.turista_nombre;
                const escapar = texto => $('<div>').text(texto || '').html().replace(/"/g, '&quot;');
                $('#reda-modal-solicitud-informacion').remove();
                $('body').append(`
                    <div class="modal fade" id="reda-modal-solicitud-informacion" tabindex="-1" aria-labelledby="reda-titulo-solicitud" aria-hidden="true">
                      <div class="modal-dialog modal-dialog-centered"><div class="modal-content">
                        <form id="reda-form-solicitud">
                          <div class="modal-header"><h5 class="modal-title" id="reda-titulo-solicitud">${trans["Solicitud de información adicional"] || "Solicitud de información adicional"}</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button></div>
                          <div class="modal-body">
                            <label class="form-label" for="reda-destino-informacion">${trans["Solicitar a"] || "Solicitar a"}</label>
                            <select class="form-select mb-3" id="reda-destino-informacion" name="destino" required>
                              <option value="demandante">${escapar(nombreDemandante)} (${trans["demandante"] || "demandante"})</option>
                              <option value="demandado">${escapar(nombreDemandado)} (${trans["demandado"] || "demandado"})</option>
                              <option value="ambos">${trans["Ambos"] || "Ambos"}</option>
                            </select>
                            <label class="form-label" for="reda-texto-informacion">${trans["Solicitud"] || "Solicitud"}</label>
                            <label class="form-label d-block" for="reda-plantilla-informacion">${trans["Si desea puede seleccionar un texto predefinido"] || "Si desea puede seleccionar un texto predefinido"}</label>
                            <select class="form-select" id="reda-plantilla-informacion" disabled>
                              <option value="" aria-label="${escapar(trans["Escribir solicitud manualmente"] || "Escribir solicitud manualmente")}"></option>
                            </select>
                            <div class="reda-estado-plantillas small my-2" role="status" aria-live="polite"></div>
                            <textarea class="reda-texto-solicitud mb-3" id="reda-texto-informacion" name="solicitud" maxlength="10000" required></textarea>
                            <label class="form-label" for="reda-horas-informacion">${trans["Plazo en horas"] || "Plazo en horas"}</label>
                            <input class="form-control mb-3" type="number" id="reda-horas-informacion" name="horas" min="1" step="1" required>
                            <label class="form-label" for="reda-archivo-informacion">${trans["Archivos complementarios (opcional)"] || "Archivos complementarios (opcional)"}</label>
                            <input class="visually-hidden reda-entrada-adjuntos" type="file" id="reda-archivo-informacion" accept=".jpg,.jpeg,.png,.webp,.pdf" multiple>
                            <div><button type="button" class="btn btn-outline-success reda-adjuntar-informacion">${trans["Adjuntar archivos"] || "Adjuntar archivos"}</button></div>
                            <small class="text-muted d-block mt-2">${trans["Hasta 5 archivos JPG, PNG, WebP o PDF de 10 MB cada uno."] || "Hasta 5 archivos JPG, PNG, WebP o PDF de 10 MB cada uno."}</small>
                            <div class="reda-error-adjuntos text-danger mt-2" role="alert"></div>
                            <div class="reda-adjuntos-informacion mt-2"></div>
                          </div>
                          <div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">${trans["Cancelar"] || "Cancelar"}</button><button type="submit" class="btn btn-success">${trans["Enviar solicitud"] || "Enviar solicitud"}</button></div>
                        </form>
                      </div></div>
                    </div>`);
                const elemento = document.getElementById('reda-modal-solicitud-informacion');
                const modal = bootstrap.Modal.getOrCreateInstance(elemento);
                const $modal = $(elemento);
                const selectorAdjuntos = crearSelectorAdjuntosInformacion($modal);
                const $selectorPlantillas = $modal.find('#reda-plantilla-informacion');
                const $textoSolicitud = $modal.find('#reda-texto-informacion');
                const $estadoPlantillas = $modal.find('.reda-estado-plantillas');
                let plantillas = [];
                $textoSolicitud.on('input', function () {
                    const seleccionada = plantillas.find(opcion => String(opcion.id) === $selectorPlantillas.val());
                    if (seleccionada && seleccionada.texto !== this.value) $selectorPlantillas.val('');
                });
                $selectorPlantillas.on('change', function () {
                    const plantilla = plantillas.find(opcion => String(opcion.id) === this.value);
                    if (!plantilla) return;
                    if (Array.from(plantilla.texto).length > 10000) {
                        $estadoPlantillas.text(trans["La solicitud no puede superar 10000 caracteres."] || "La solicitud no puede superar 10000 caracteres.").addClass('text-danger');
                        $(this).val('');
                        return;
                    }
                    $estadoPlantillas.empty().removeClass('text-danger');
                    $textoSolicitud.val(plantilla.texto).trigger('input');
                    const campo = $textoSolicitud[0];
                    campo.style.height = '0px';
                    const estilos = window.getComputedStyle(campo);
                    const bordes = parseFloat(estilos.borderTopWidth) + parseFloat(estilos.borderBottomWidth);
                    campo.style.height = `${campo.scrollHeight + bordes}px`;
                });
                /** Consulta las opciones sin bloquear la escritura manual y permite reintentar si falla. */
                const cargarPlantillas = async () => {
                    $selectorPlantillas.prop('disabled', true);
                    $estadoPlantillas.removeClass('text-danger').empty()
                        .append($('<span class="spinner-border spinner-border-sm me-1" aria-hidden="true"></span>'))
                        .append(document.createTextNode(trans["Cargando plantillas..."] || "Cargando plantillas..."));
                    try {
                        const resultado = await $.ajax({
                            url: APP_URL + '/admin/reda/disputas/informacion-adicional/' + item.id + '/plantillas',
                            type: 'GET'
                        });
                        if (!resultado.success || !Array.isArray(resultado.respuesta)) throw new Error('Respuesta inválida');
                        plantillas = resultado.respuesta;
                        $selectorPlantillas.find('option:not(:first)').remove();
                        plantillas.forEach(plantilla => {
                            $('<option></option>').val(String(plantilla.id)).text(plantilla.nombre).appendTo($selectorPlantillas);
                        });
                        $selectorPlantillas.prop('disabled', !plantillas.length);
                        $estadoPlantillas.text(plantillas.length ? '' : (trans["No hay textos predefinidos disponibles."] || "No hay textos predefinidos disponibles."));
                    } catch (error) {
                        console.error('Error al cargar plantillas de solicitud:', error);
                        $estadoPlantillas.addClass('text-danger').empty()
                            .append(document.createTextNode((trans["No se pudieron cargar las plantillas de solicitud."] || "No se pudieron cargar las plantillas de solicitud.") + ' '))
                            .append($('<button type="button" class="btn btn-link btn-sm p-0"></button>')
                                .text(trans["Reintentar"] || "Reintentar").on('click', cargarPlantillas));
                    }
                };
                $(elemento).on('hidden.bs.modal', () => {
                    selectorAdjuntos.limpiar();
                    $(`#paso-mediacion-${item.id}`).html(generarOpcionesPasos(item.paso_actual));
                });
                $('#reda-form-solicitud').on('submit', async function (evento) {
                    evento.preventDefault();
                    const datos = new FormData(this);
                    selectorAdjuntos.agregarA(datos);
                    datos.append('disputa_id', item.id);
                    datos.append('_token', $('meta[name="csrf-token"]').attr('content'));
                    const boton = $(this).find('[type="submit"]').prop('disabled', true);
                    window.RedaNotificaciones.esperar();
                    try {
                        const respuesta = await $.ajax({ url: APP_URL + '/admin/reda/disputas/informacion-adicional', type: 'POST', data: datos, processData: false, contentType: false });
                        modal.hide();
                        $('.disputa-tab-item').removeClass('active');
                        $('.disputa-tab-item[data-status="espera"]').addClass('active');
                        await cargarMediaciones('espera', 1, respuesta.respuesta.disputa_id);
                        const renovadas = Number(respuesta.respuesta.renovadas);
                        const pendientes = Number(respuesta.respuesta.correos_pendientes);
                        let mensaje = trans["La solicitud de información ha sido enviada."] || "La solicitud de información ha sido enviada.";
                        if (renovadas) mensaje += '<br>' + (trans["Las solicitudes anteriores vigentes ahora tienen el nuevo plazo."] || "Las solicitudes anteriores vigentes ahora tienen el nuevo plazo.");
                        if (pendientes) mensaje += '<br>' + (trans["Hay correos pendientes de envío; puede reintentarlos desde la tarjeta."] || "Hay correos pendientes de envío; puede reintentarlos desde la tarjeta.");
                        setTimeout(() => window.RedaNotificaciones.notificar(trans["Información"] || "Información", mensaje, 'exito'), 500);
                    } catch (error) {
                        const mensajeError = error.status === 413
                            ? (trans["Los archivos superan el tamaño permitido por el servidor. Reduce su tamaño e inténtalo de nuevo."] || "Los archivos superan el tamaño permitido por el servidor. Reduce su tamaño e inténtalo de nuevo.")
                            : (error.responseJSON?.mensaje_usuario || (trans["No se pudo crear la solicitud de información."] || "No se pudo crear la solicitud de información."));
                        window.RedaNotificaciones.notificar(trans["Error"] || "Error", mensajeError, 'error');
                        boton.prop('disabled', false);
                    }
                });
                modal.show();
                cargarPlantillas();
            };

            $(document).on('click', '.reda-historial-tab', function (evento) {
                evento.stopPropagation();
                const boton = $(this);
                const $historial = boton.closest('.reda-historial-mediacion');
                const persona = boton.data('persona');
                $historial.find('.reda-historial-tab').removeClass('active');
                boton.addClass('active');
                cargarHistorialMediacion($historial.data('disputa'), persona, 1, $historial);
            });

            $(document).on('click', '.reda-historial-expandir', function (evento) {
                evento.stopPropagation();
                const boton = $(this);
                const historial = boton.closest('.reda-historial-mediacion');
                const expandido = boton.attr('aria-expanded') !== 'true';
                const trans = window.RedaAlojamientoJson || {};
                boton.attr('aria-expanded', String(expandido)).text(expandido ? (trans["Ver menos"] || "Ver menos") : (trans["Ver más"] || "Ver más"));
                historial.find('.reda-historial-elementos').toggleClass('reda-historial-compacto', !expandido);
                historial.find('.reda-historial-controles').toggleClass('d-none', !expandido).toggleClass('d-flex', expandido);
            });

            $(document).on('click', '.reda-historial-anterior, .reda-historial-siguiente', function (evento) {
                evento.stopPropagation();
                const boton = $(this);
                const $historial = boton.closest('.reda-historial-mediacion');
                const persona = $historial.find('.reda-historial-tab.active').data('persona');
                cargarHistorialMediacion($historial.data('disputa'), persona, boton.data('pagina'), $historial);
            });

            $(document).on('click', '.reda-solicitar-mas', function (evento) {
                evento.stopPropagation();
                const item = mediacionesCargadas.find(m => m.id == $(this).data('id'));
                if (item) abrirSolicitudInformacion(item);
            });

            $(document).on('click', '.reda-reintentar-correos', async function (evento) {
                evento.stopPropagation();
                const boton = $(this).prop('disabled', true);
                const trans = window.RedaAlojamientoJson || {};
                window.RedaNotificaciones.esperar();
                try {
                    const respuesta = await $.ajax({ url: APP_URL + '/admin/reda/disputas/informacion-adicional/' + boton.data('id') + '/reintentar', type: 'POST', data: { _token: $('meta[name="csrf-token"]').attr('content') } });
                    boton.closest('div').remove();
                    window.RedaNotificaciones.notificar(trans["Información"] || "Información", respuesta.mensaje_usuario, 'exito');
                } catch (error) {
                    boton.prop('disabled', false);
                    window.RedaNotificaciones.notificar(trans["Error"] || "Error", error.responseJSON?.mensaje_usuario || (trans["No se pudieron enviar los correos."] || "No se pudieron enviar los correos."), 'error');
                }
            });

            // Las transiciones disponibles actualizan la mediación o abren el formulario.
            $(document).on('change', '.reda-select-paso-mediacion', async function(e) {
                e.stopPropagation();
                const selector = $(this);
                const disputaId = selector.data('disputa-id');
                const item = mediacionesCargadas.find(m => m.id == disputaId);
                const trans = window.RedaAlojamientoJson || {};
                if (!item) {
                    console.error('REDA Admin: No se encontró la mediación seleccionada:', disputaId);
                    alert(trans["No se pudo actualizar la mediación. Intente nuevamente."] || "No se pudo actualizar la mediación. Intente nuevamente.");
                    return;
                }

                if (selector.val() === 'Solicitud de información adicional') {
                    abrirSolicitudInformacion(item);
                    return;
                }
                if (selector.val() !== 'En revisión') {
                    selector.html(generarOpcionesPasos(item.paso_actual));
                    const mensaje = trans["Este paso todavía no está disponible."] || "Este paso todavía no está disponible.";
                    if (window.RedaNotificaciones && typeof window.RedaNotificaciones.notificar === 'function') {
                        window.RedaNotificaciones.notificar(trans["Información"] || "Información", mensaje, 'info');
                    } else {
                        alert(mensaje);
                    }
                    return;
                }

                selector.prop('disabled', true);
                if (window.RedaNotificaciones && typeof window.RedaNotificaciones.esperar === 'function') {
                    window.RedaNotificaciones.esperar();
                }
                const respuesta = await ponerMediacionEnRevision(disputaId);
                if (!respuesta.success) {
                    selector.html(generarOpcionesPasos(item.paso_actual)).prop('disabled', false);
                    if (window.RedaNotificaciones && typeof window.RedaNotificaciones.notificar === 'function') {
                        window.RedaNotificaciones.notificar(trans["Error"] || "Error", respuesta.mensaje_usuario, 'error');
                    } else {
                        if (window.RedaNotificaciones && typeof window.RedaNotificaciones.ocultar === 'function') {
                            window.RedaNotificaciones.ocultar();
                        }
                        alert(respuesta.mensaje_usuario);
                    }
                    return;
                }

                $('.disputa-tab-item').removeClass('active');
                $('.disputa-tab-item[data-status="revision"]').addClass('active');
                await cargarMediaciones('revision', 1, respuesta.respuesta.disputa_id);
            });

            // Manejo de clics en los items de la lista para seleccionar
            $(document).on('click', '.card-mediacion', function(e) {
                // Si el clic fue en un elemento expandible, botón, trigger de visor o controles de asignación de agente, no procesamos la selección
                if ($(e.target).closest('.reda-expandible').length || 
                    $(e.target).closest('.btn-ver-mensajes-mediacion').length ||
                    $(e.target).closest('.reda-viewer-trigger').length ||
                    $(e.target).closest('.select-asignar-agente-disputa').length ||
                    $(e.target).closest('.reda-select-paso-mediacion').length ||
                    $(e.target).closest('.reda-etiqueta-paso').length ||
                    $(e.target).closest('.switch-tomar-mediacion').length ||
                    $(e.target).closest('.btn-cambiar-agente-asignado').length ||
                    $(e.target).closest('.btn-cancelar-cambio-agente').length ||
                    $(e.target).closest('.form-switch').length ||
                    $(e.target).closest('.form-check-label').length) {
                    return;
                }
                const id = $(this).attr('data-id');
                seleccionarMediacion(id, true); // Scroll activado al tocar manualmente
            });

            // Manejo unificado de expansión independiente (Admin)
            $(document).on('click', '.reda-expandible', function(e) {
                e.preventDefault();
                e.stopPropagation();

                const $el = $(this);
                $el.toggleClass('expanded');

                // Si el elemento está dentro de una tarjeta del listado, actualizamos la selección (sin scroll)
                const card = $el.closest('.card-mediacion');
                if (card.length) {
                    const id = card.attr('data-id');
                    if (id) {
                        seleccionarMediacion(id, false); 
                    }
                }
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

            // Click en botón ver detalle dentro del resumen (sidebar o móvil)
            $(document).on('click', '.btn-ver-detalle-sidebar', function(e) {
                e.stopPropagation();
                const id = $(this).attr('data-id');
                abrirDetalleMediacion(id);
            });

            // Click en "Ver mensajes"
            $(document).off('click', '.btn-ver-mensajes-mediacion').on('click', '.btn-ver-mensajes-mediacion', function(e) {
                e.preventDefault();
                e.stopPropagation();
                const bookingId = $(this).attr('data-booking-id') || $(this).data('booking-id');
                const disputaId = $(this).attr('data-id') || $(this).data('id');
                
                abrirMensajesMediacion(bookingId, disputaId);
            });

            // Controles de Zoom (Escritorio)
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
            $(document).on('wheel', '#media-content-container', function(e) {
                if (window.innerWidth < 768 || !$('#media-viewer-img').length) return;
                e.preventDefault();
                if (e.originalEvent.deltaY < 0) {
                    currentZoom = Math.min(currentZoom + zoomStep, maxZoom);
                } else {
                    currentZoom = Math.max(currentZoom - zoomStep, minZoom);
                }
                applyZoom();
            });

            // Manejo global para arrastre (Panning)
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

            // Sustituir el borrador por la respuesta elegida sin enviarla.
            $(document).on('change', '#reda-respuestas-rapidas', function () {
                const $selector = $(this);
                const $mensaje = $('#input-mensaje-admin');
                const texto = $selector.find(':selected').data('texto');
                if (typeof texto !== 'string') return;
                $mensaje.val(texto).trigger('input').trigger('focus');
                $selector.val('');
            });

            // Enter envía; Shift+Enter permite escribir varias líneas.
            $(document).off('keydown', '#input-mensaje-admin').on('keydown', '#input-mensaje-admin', function(e) {
                if (e.which === 13 && !e.shiftKey && !e.originalEvent?.isComposing) {
                    e.preventDefault();
                    e.stopPropagation();
                    $('#btn-enviar-mensaje-admin').click();
                }
            });

            // Acción del botón enviar (Directo)
            $(document).off('click', '#btn-enviar-mensaje-admin').on('click', '#btn-enviar-mensaje-admin', async function(e) {
                e.preventDefault();
                e.stopImmediatePropagation();
                
                const $btn = $(this);
                const bookingId = $btn.attr('data-booking-id') || $btn.data('booking-id');
                const message = $('#input-mensaje-admin').val().trim();
                const receiverId = 0; // Para mediaciones, enviamos al "grupo" (broadcast)

                if (!message) return;
                
                if (!bookingId) {
                    const msgErrId = window.RedaAlojamientoJson["Error: No se identificó la reservación. Cierre el chat y ábralo de nuevo."] || "Error: No se identificó la reservación. Cierre el chat y ábralo de nuevo.";
                    alert(msgErrId);
                    return;
                }

                if (window.RedaNotificaciones && typeof window.RedaNotificaciones.esperar === 'function') {
                    window.RedaNotificaciones.esperar();
                }

                try {
                    const response = await enviarMensajeAdmin(bookingId, message, receiverId);

                    if (window.RedaNotificaciones && typeof window.RedaNotificaciones.ocultar === 'function') {
                        window.RedaNotificaciones.ocultar();
                    }

                    if (response.success) {
                        $('#input-mensaje-admin').val('');
                        // Recargar mensajes
                        const data = await obtenerMensajesMediacion(bookingId);
                        if (data.success) {
                            renderizarMensajes(data.respuesta.messages, data.respuesta.booking, data.respuesta.current_user_id);
                        }
                    } else {
                        const msgErr = response.mensaje_usuario || 'Error al enviar mensaje';
                        if (window.RedaNotificaciones && typeof window.RedaNotificaciones.error === 'function') {
                            window.RedaNotificaciones.error(msgErr);
                        } else {
                            alert(msgErr);
                        }
                    }
                } catch (err) {
                    console.error('REDA Admin: Excepción al enviar mensaje:', err);
                    if (window.RedaNotificaciones && typeof window.RedaNotificaciones.ocultar === 'function') {
                        window.RedaNotificaciones.ocultar();
                    }
                }
            });

            // -------------------------------------------------------------
            // GESTIÓN DE AGENTE EN MEDIACIONES (ROL 1 SELECT, ROL 2 SWITCH)
            // -------------------------------------------------------------

            /**
             * Sincroniza el selector, la tarjeta y las líneas de tiempo con la asignación guardada.
             * @param {object} datos - Datos de asignación devueltos por el servidor.
             */
            const actualizarAsignacionMediacion = (datos) => {
                const item = mediacionesCargadas.find(m => m.id == datos.disputa_id);
                if (!item) return;

                item.id_usuario_agente_asignado = datos.agente_id;
                item.paso_actual = datos.paso_actual;
                item.agente = {
                    id: datos.agente_id,
                    nombre: datos.agente_nombre,
                    foto: datos.agente_foto
                };

                $(`#paso-mediacion-${datos.disputa_id}`).html(generarOpcionesPasos(item.paso_actual));
                const nuevoBloqueHtml = generarBloqueAgenteAsignadoHtml(item, datos.agente_nombre, datos.agente_foto);
                $(`.bloque-agente-${datos.disputa_id}`).replaceWith(nuevoBloqueHtml);

                if (mediacionSeleccionadaId == datos.disputa_id && window.innerWidth >= 768) {
                    renderizarTimeline(item.paso_actual, '#reda-timeline-container');
                    renderizarResumenMediacion(item, '#disputas-info-extra-content');
                }

                const detalleMovil = $(`#mobile-detail-${datos.disputa_id} .mobile-detail-content`);
                if (detalleMovil.length && !detalleMovil.hasClass('d-none')) {
                    renderizarTimeline(item.paso_actual, `#mobile-detail-${datos.disputa_id} .mobile-timeline-container`);
                    renderizarResumenMediacion(item, `#mobile-detail-${datos.disputa_id} .mobile-resumen-container`);
                }
            };

            // Evento: Selección de agente desde <select> (Rol 1)
            $(document).on('change', '.select-asignar-agente-disputa', async function(e) {
                e.preventDefault();
                e.stopPropagation();

                const select = $(this);
                const disputaId = select.data('disputa-id');
                const agenteId = select.val();
                const trans = window.RedaAlojamientoJson || {};

                if (!agenteId) return;

                if (window.RedaNotificaciones && typeof window.RedaNotificaciones.esperar === 'function') {
                    window.RedaNotificaciones.esperar();
                }

                const respuesta = await asignarAgenteDisputa(disputaId, agenteId);

                if (window.RedaNotificaciones && typeof window.RedaNotificaciones.ocultar === 'function') {
                    window.RedaNotificaciones.ocultar();
                }

                if (respuesta.success) {
                    actualizarAsignacionMediacion(respuesta.respuesta);

                    if (window.RedaNotificaciones && typeof window.RedaNotificaciones.notificar === 'function') {
                        window.RedaNotificaciones.notificar(trans["¡Éxito!"] || "¡Éxito!", respuesta.mensaje_usuario, 'exito');
                    }
                } else {
                    select.val('');
                    if (window.RedaNotificaciones && typeof window.RedaNotificaciones.notificar === 'function') {
                        window.RedaNotificaciones.notificar(trans["Error"] || "Error", respuesta.mensaje_usuario, 'error');
                    } else {
                        alert(respuesta.mensaje_usuario);
                    }
                }
            });

            // Evento: Suiche "Tomar mediación" (Rol 2)
            $(document).on('change', '.switch-tomar-mediacion', async function(e) {
                e.preventDefault();
                e.stopPropagation();

                const switchInput = $(this);
                const disputaId = switchInput.data('disputa-id');
                const trans = window.RedaAlojamientoJson || {};

                if (!switchInput.is(':checked')) {
                    return;
                }

                if (window.RedaNotificaciones && typeof window.RedaNotificaciones.esperar === 'function') {
                    window.RedaNotificaciones.esperar();
                }

                const respuesta = await asignarAgenteDisputa(disputaId);

                if (window.RedaNotificaciones && typeof window.RedaNotificaciones.ocultar === 'function') {
                    window.RedaNotificaciones.ocultar();
                }

                if (respuesta.success) {
                    actualizarAsignacionMediacion(respuesta.respuesta);

                    if (window.RedaNotificaciones && typeof window.RedaNotificaciones.notificar === 'function') {
                        window.RedaNotificaciones.notificar(trans["¡Éxito!"] || "¡Éxito!", respuesta.mensaje_usuario, 'exito');
                    }
                } else {
                    switchInput.prop('checked', false);
                    if (window.RedaNotificaciones && typeof window.RedaNotificaciones.notificar === 'function') {
                        window.RedaNotificaciones.notificar(trans["Error"] || "Error", respuesta.mensaje_usuario, 'error');
                    } else {
                        alert(respuesta.mensaje_usuario);
                    }
                }
            });

            // Evento: Reasignar agente para Rol 1 (Botón lápiz)
            $(document).on('click', '.btn-cambiar-agente-asignado', function(e) {
                e.preventDefault();
                e.stopPropagation();

                const disputaId = $(this).data('disputa-id');
                const item = mediacionesCargadas.find(m => m.id == disputaId);
                const trans = window.RedaAlojamientoJson || {};
                if (!item) return;

                let opcionesAgentes = `<option value="">-- ${trans["Seleccionar agente..."] || "Seleccionar agente..."} --</option>`;
                if (Array.isArray(agentesDisponibles) && agentesDisponibles.length > 0) {
                    agentesDisponibles.forEach(ag => {
                        const seleccionado = (item.id_usuario_agente_asignado == ag.id) ? 'selected' : '';
                        const rolEtiqueta = ag.rol_nombre ? ` (${ag.rol_nombre})` : '';
                        opcionesAgentes += `<option value="${ag.id}" ${seleccionado}>${ag.nombre}${rolEtiqueta}</option>`;
                    });
                }

                const selectHtml = `
                    <div class="mb-3 bloque-agente-${item.id}">
                        <div class="d-flex align-items-center justify-content-between mb-1">
                            <span class="text-muted text-10 leading-tight">${trans["Asignar agente:"] || "Asignar agente:"}</span>
                            <button type="button" class="btn btn-link btn-sm text-danger p-0 btn-cancelar-cambio-agente text-10" data-disputa-id="${item.id}">
                                ${trans["Cancelar"] || "Cancelar"}
                            </button>
                        </div>
                        <div class="input-group input-group-sm">
                            <select class="form-select form-select-sm select-asignar-agente-disputa text-11" data-disputa-id="${item.id}">
                                ${opcionesAgentes}
                            </select>
                        </div>
                    </div>
                `;
                $(`.bloque-agente-${disputaId}`).replaceWith(selectHtml);
            });

            // Evento: Cancelar cambio de agente para Rol 1
            $(document).on('click', '.btn-cancelar-cambio-agente', function(e) {
                e.preventDefault();
                e.stopPropagation();

                const disputaId = $(this).data('disputa-id');
                const item = mediacionesCargadas.find(m => m.id == disputaId);
                if (!item) return;

                if (item.agente) {
                    const bloqueHtml = generarBloqueAgenteAsignadoHtml(item, item.agente.nombre, item.agente.foto);
                    $(`.bloque-agente-${disputaId}`).replaceWith(bloqueHtml);
                } else {
                    const bloqueHtml = generarSeccionAgenteHtml(item);
                    $(`.bloque-agente-${disputaId}`).replaceWith(bloqueHtml);
                }
            });

            // Navegación del timeline (Escritorio)
            $(document).on('click', '#timeline-prev', function() {
                const container = $('#reda-timeline-container');
                container.animate({ scrollLeft: container.scrollLeft() - 150 }, 300);
            });

            $(document).on('click', '#timeline-next', function() {
                const container = $('#reda-timeline-container');
                container.animate({ scrollLeft: container.scrollLeft() + 150 }, 300);
            });

            // Manejo de paginación
            $(document).on('click', '#disputas-pagination-container .pagination a', function(e) {
                e.preventDefault();
                const pageUrl = $(this).attr('href');
                if (!pageUrl) return;

                const urlParams = new URLSearchParams(new URL(pageUrl).search);
                const page = urlParams.get('page');
                const status = $('.disputa-tab-item.active').attr('data-status') || 'todos';

                cargarMediaciones(status, page);
            });

            // Carga inicial (Todos)
            cargarMediaciones('todos');
        }
    });
})(jQuery);
