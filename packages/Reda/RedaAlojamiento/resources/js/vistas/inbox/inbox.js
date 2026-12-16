/**
 * Resumen: Controlador Javascript para la vista de Inbox personalizada del plugin Reda.
 * Gestiona la carga dinámica de conversaciones, el envío de mensajes mediante AJAX,
 * la navegación optimizada para dispositivos móviles (estilo WhatsApp) y la
 * neutralización de scripts originales para evitar conflictos de eventos. Integra
 * solicitudes de información adicional desde mensajes y enlaces de correo, y avisa
 * al módulo de solicitudes al sustituir dinámicamente los mensajes y actualiza el chat al responder.
 * Aplica además el diseño compartido del área de usuario y mantiene sincronizados
 * los datos y la visibilidad de la reserva al cambiar de conversación en móvil.
 * Permite abrir reservas sin mensajes y selecciona hilos agrupados desde enlaces directos.
 */
import './informacionAdicional';
import { agregarEncabezadoArea } from '../../general/navegacionUsuario.js';
"use strict";

(function($) {
    // Flag global para evitar duplicidad de carga
    if (window.RedaInboxBound) return;
    window.RedaInboxBound = true;

    // NEUTRALIZACIÓN INMEDIATA (Document Level)
    $(document).off('click', '.conversassion');
    $(document).off('click', '.chat');
    $(document).off('keyup', '.cht_msg');

    var ls = localStorage.getItem("selected_reda");
    var selected = false;
    var list = [];
    var open = null;
    var isSending = false;
    let solicitudConversacion = 0;

    /**
     * Realiza una petición AJAX para cargar el detalle completo de un booking y sus mensajes en el Inbox.
     * @param {number|string} id - ID de la reservación (booking).
     * @returns {Promise<Object>} Promesa con los datos renderizados del inbox y la reserva.
     */
    const apiCargarBooking = (id) => {
        return new Promise((resolve) => {
            $.ajax({
                url: APP_URL + '/reda/messaging/booking',
                data: {
                    "_token": $('meta[name="csrf-token"]').attr('content'),
                    'id': id,
                },
                type: 'POST',
                dataType: 'json',
                success: (data) => resolve(data),
                error: (x) => {
                    let res = {}; try { res = JSON.parse(x.responseText); } catch (e) {}
                    resolve({
                        success: false,
                        mensaje_usuario: res.mensaje_usuario || (window.RedaAlojamientoJson["Error al cargar"] || "Error al cargar"),
                        code: x.status || 500
                    });
                }
            });
        });
    };

    /** Recarga la conversación visible tras enviar información privada. */
    window.RedaActualizarChatInformacion = async () => {
        const id = $('.send-btn').attr('data-booking');
        if (!id) return;
        const datos = await apiCargarBooking(id);
        if (!datos.success) throw new Error(datos.mensaje_usuario);
        if (String($('.send-btn').attr('data-booking')) !== String(id)) return;
        $('#messages').html(datos.respuesta.inbox);
        $(document).trigger('reda:mensajes-actualizados');
    };

    /**
     * Envía una respuesta de mensaje al servidor mediante AJAX.
     * @param {Object} params - Parámetros del mensaje (msg, booking_id, receiver_id, property_id).
     * @returns {Promise<Object>} Promesa con el resultado de la operación.
     */
    const apiResponderMensaje = (params) => {
        return new Promise((resolve) => {
            $.ajax({
                url: APP_URL + '/reda/messaging/reply',
                data: {
                    "_token": $('meta[name="csrf-token"]').attr('content'),
                    ...params
                },
                type: 'POST',
                dataType: 'json',
                success: (data) => resolve(data),
                error: (x) => {
                    let res = {}; try { res = JSON.parse(x.responseText); } catch (e) {}
                    resolve({
                        success: false,
                        mensaje_usuario: res.mensaje_usuario || (window.RedaAlojamientoJson["Error al enviar mensaje"] || "Error al enviar mensaje"),
                        code: x.status || 500
                    });
                }
            });
        });
    };

    /**
     * Desplaza el contenedor de chat al final y asegura la visibilidad del input en dispositivos móviles.
     * @returns {void}
     */
    function scrollChatToBottom() {
        const wrap = document.querySelector(".message-wrap-reda");
        if (wrap) {
            wrap.scrollTop = wrap.scrollHeight;
        }
        
        // En móvil (WhatsApp Style), forzamos que el footer (input) sea visible
        if (window.innerWidth < 768) {
            const footer = document.querySelector(".message-footer");
            if (footer) {
                // Pequeño retardo para asegurar que el DOM se haya actualizado y el teclado se considere
                setTimeout(() => {
                    footer.scrollIntoView({ behavior: 'smooth', block: 'end' });
                }, 150);
            }
        }
    }

    /**
     * Inicializa el procesamiento de la lista de conversaciones y vincula los eventos iniciales.
     * Prioriza la reserva indicada en la URL (?id=...), incluso si su hilo está
     * agrupado bajo otra reserva o aún no aparece en la lista.
     * @returns {void}
     */
    function process() {
        console.log('REDA Inbox: Vinculando eventos...');
        list = document.querySelectorAll(".list");
        open = document.querySelector(".open a");

        // Neutralización Directa de scripts antiguos
        $('.conversassion').off('click');
        $('.chat').off('click');
        $('.cht_msg').off('keyup');

        // Detectar si la URL trae un booking_id específico (?id=...)
        const urlParams = new URLSearchParams(window.location.search);
        const urlBookingId = urlParams.get('id');

        let targetIndex = -1;
        const envioActual = $('#messages .send-btn');
        const reservaAbierta = envioActual.attr('data-booking');
        const enlaceDirecto = urlBookingId && reservaAbierta === String(Number(urlBookingId));
        if (enlaceDirecto) {
            const propiedad = envioActual.attr('data-property');
            const participante = envioActual.attr('data-receiver');
            list.forEach((l, i) => {
                if ($(l).attr('data-reda-propiedad-id') === propiedad
                    && $(l).attr('data-reda-participante-id') === participante) {
                    targetIndex = i;
                }
            });
        }

        if (targetIndex !== -1) {
            selected = true;
            // Si viene con ID específico, en móvil mostramos la conversación directamente
            const activarEnMovil = window.innerWidth < 768;
            click(list[targetIndex], targetIndex, activarEnMovil);
            try {
                list[targetIndex].scrollIntoView({ behavior: 'smooth', block: 'center' });
            } catch (e) {}
        } else if (enlaceDirecto) {
            selected = true;
            if (window.innerWidth < 768) {
                $('.reda-inbox-wrapper').addClass('chat-active');
                actualizarVisibilidadReserva();
            }
        } else if (ls != null && list[ls]) {
            selected = true;
            // No activar vista de chat automáticamente en móvil al cargar si no viene de acción directa
            click(list[ls], ls, false);
        } else if (!selected && list[0]) {
            click(list[0], 0, false);
        }

        list.forEach((l, i) => {
            $(l).on("click", function() {
                // Al hacer clic manualmente, activamos la vista de chat
                click(l, i, true);
            });
        });
    }

    /**
     * Sincroniza los detalles de la reserva con el chat móvil y su estado de carga.
     * En escritorio Bootstrap conserva el panel visible.
     */
    const actualizarVisibilidadReserva = () => {
        const reserva = $('#booking');
        const chatAbierto = $('.reda-inbox-wrapper').hasClass('chat-active');
        reserva.toggleClass('d-none', !chatAbierto || reserva.hasClass('reda-inbox-reserva-cargando'));
    };

    /**
     * Gestiona el evento de clic en un elemento de la lista de conversaciones.
     * Ajusta clases activas y maneja la visibilidad en móviles.
     * @param {HTMLElement} l - El elemento de la lista clickeado.
     * @param {number} index - Índice del elemento en la lista.
     * @param {boolean} isManual - Indica si el clic fue realizado por el usuario.
     * @returns {void}
     */
    function click(l, index, isManual = true) {
        list = document.querySelectorAll(".list");
        list.forEach(x => { x.classList.remove("active"); });
        if (l) {
            l.classList.add("active");
            // WhatsApp Style: Mostrar el chat en móvil solo si es clic manual
            if (isManual && window.innerWidth < 768) {
                $('.reda-inbox-wrapper').addClass('chat-active');
                actualizarVisibilidadReserva();
            }
            
            const wrap = document.querySelector(".message-wrap-reda");
            if (wrap) scrollChatToBottom();
            localStorage.setItem("selected_reda", index);
        }
    }

    // Botón de regresar en móvil (WhatsApp Style)
    $(document).on('click', '.btn-back-to-list', function() {
        $('.reda-inbox-wrapper').removeClass('chat-active');
        actualizarVisibilidadReserva();
    });

    $(document).on('click', '.open a', function(e) {
        // Desactivado logic antigua UP/DOWN
        return false;
    });

    // --- MANEJO DE EVENTOS CON CONTROL DE PROPAGACIÓN ---
    
    $(document).on('click', '.conversassion', async function(e) {
        e.stopImmediatePropagation(); // Evita ejecución de scripts originales (vRent)
        
        var id = $(this).data('id');
        const solicitudActual = ++solicitudConversacion;
        const $bookingContainer = $('#booking');
        console.log('REDA Inbox: Cargando conversation ID:', id);

        // Evitar recarga redundante si la conversación ya es la activa y coincide en el DOM
        const activeSendBtn = $('.send-btn');
        const currentBookingInDom = activeSendBtn.attr('data-booking') || activeSendBtn.data('booking');
        if (String(currentBookingInDom) === String(id) && $(this).hasClass('active') && $('#messages .message-wrap-reda').length) {
            console.log('REDA Inbox: La conversación ID ' + id + ' ya está activa en pantalla.');
            $bookingContainer.removeClass('reda-inbox-reserva-cargando');
            if (window.RedaNotificaciones && typeof window.RedaNotificaciones.ocultar === 'function') {
                window.RedaNotificaciones.ocultar();
            }
            if (window.innerWidth < 768) {
                $('.reda-inbox-wrapper').addClass('chat-active');
            }
            actualizarVisibilidadReserva();
            return;
        }

        $bookingContainer.addClass('reda-inbox-reserva-cargando');
        actualizarVisibilidadReserva();
        if (window.RedaNotificaciones && typeof window.RedaNotificaciones.esperar === 'function') {
            window.RedaNotificaciones.esperar();
        }
        
        const data = await apiCargarBooking(id);

        if (solicitudActual !== solicitudConversacion) return;

        if (window.RedaNotificaciones && typeof window.RedaNotificaciones.ocultar === 'function') {
            window.RedaNotificaciones.ocultar();
        }

        if (data.success) {
            $('#msg-' + id).removeClass('text-success font-weight-bold');
            $('#unread-badge-' + id).remove(); // Eliminar el badge al abrir la conversación
            $('#messages').empty().html(data.respuesta.inbox);
            $(document).trigger('reda:mensajes-actualizados');
            
            // Inyectamos el contenido de la reserva y marcamos si permite mediación
            $bookingContainer.empty().html(data.respuesta.booking);
            $bookingContainer.removeClass('reda-inbox-reserva-cargando');
            actualizarVisibilidadReserva();
            
            // Guardamos el flag para que mensajes.js lo use sin parpadeos
            $bookingContainer.attr('data-permite-mediacion', data.respuesta.permite_mediacion ? 'true' : 'false');
            
            setTimeout(() => {
                scrollChatToBottom();
            }, 100);
        } else {
            alert(data.mensaje_usuario);
        }
    });

    $(document).on('click', '.chat', async function(e) {
        e.stopImmediatePropagation();
        
        if (isSending) return; // Evita doble envío accidental
        
        var msg = $('.cht_msg').val();
        if (!msg || !msg.trim()) return;

        // --- VERIFICACIÓN DE SEGURIDAD REDA ---
        if (detectarInformacionSensible(msg)) {
            $('#modalAdvertenciaMensajeReda').modal('show');
            return; // Detenemos el envío
        }
        // --------------------------------------

        var booking_id = $(this).data('booking');
        var receiver_id = $(this).data('receiver');
        var property_id = $(this).data('property');

        isSending = true;
        console.log('REDA Inbox: Enviando mensaje...');

        // Usar la plantilla de Blade para el mensaje enviado
        const $temp = $('#reda-temp-msg-container').clone().removeClass('d-none').removeAttr('id');
        $temp.find('.msg_txt').text(msg);
        $temp.find('.msg_time').text(window.RedaAlojamientoJson["justo ahora"] || "justo ahora");
        
        // Poblar nombre y rol desde la variable global inyectada
        if (window.RedaCurrentUser) {
            $temp.find('.sender_name').text(window.RedaCurrentUser.name);
            $temp.find('.sender_role').text(window.RedaCurrentUser.role);
        }

        if (window.RedaNotificaciones && typeof window.RedaNotificaciones.esperar === 'function') {
            window.RedaNotificaciones.esperar();
        }

        const data = await apiResponderMensaje({
            'msg': msg,
            'booking_id': booking_id,
            'receiver_id': receiver_id,
            'property_id': property_id,
        });

        if (window.RedaNotificaciones && typeof window.RedaNotificaciones.ocultar === 'function') {
            window.RedaNotificaciones.ocultar();
        }

        if (data.success && data.respuesta == 1) {
            $('.message-wrap-reda').append($temp);
            $('.cht_msg').val("");
            scrollChatToBottom();

            // Actualizar el último mensaje en el sidebar dinámicamente
            const $sidebarItem = $('.conversassion').filter(function () {
                return $(this).attr('data-reda-propiedad-id') === String(property_id)
                    && $(this).attr('data-reda-participante-id') === String(receiver_id);
            }).first();
            if ($sidebarItem.length) {
                const truncatedMsg = msg.length > 20 ? msg.substring(0, 20) + '...' : msg;
                const checkIcon = '<i class="fas fa-check mr-1"></i>';
                $sidebarItem.find('p.m-0.text-14').html(checkIcon + sanitize(truncatedMsg));
            } else {
                isSending = false;
                window.location.reload();
                return;
            }
        } else {
            alert(data.mensaje_usuario || (window.RedaAlojamientoJson["Error al enviar mensaje"] || "Error al enviar mensaje"));
        }
        
        isSending = false;
    });

    /**
     * Detecta si una cadena contiene información sensible (teléfono o email).
     * Se ha mejorado para detectar:
     * 1. Emails.
     * 2. Números de teléfono estándar.
     * 3. Secuencias de 4 o más dígitos (evasión por bloques).
     * 4. Secuencias de 4 o más números escritos en letras (español).
     * @param {string} text - El texto a analizar.
     * @returns {boolean} True si detecta patrones, false en caso contrario.
     */
    function detectarInformacionSensible(text) {
        // Regex para email
        const emailRegex = /[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}/;
        
        // Regex para teléfono (buscamos secuencias de al menos 7-8 números que pueden tener espacios, guiones o puntos)
        const phoneRegex = /(\+?\d[\d\s\.\-]{7,}\d)/;

        // Detectar secuencias de 4 o más números (consecutivos o con separadores como espacios, puntos o guiones)
        // Esto ayuda a interceptar intentos de evadir el filtro enviando números en bloques pequeños.
        const cuatroNumerosRegex = /\d[\s\.\-]*\d[\s\.\-]*\d[\s\.\-]*\d/;

        // Detectar secuencias de 4 o más números escritos en letras (español)
        // Ej: "tres cuatro nueve siete cinco"
        const palabrasNumeros = '(cero|uno|dos|tres|cuatro|cinco|seis|siete|ocho|nueve)';
        const numerosLetrasRegex = new RegExp('(' + palabrasNumeros + '[\\s\\.,\\-]*){4,}', 'i');
        
        return emailRegex.test(text) || 
               phoneRegex.test(text) || 
               cuatroNumerosRegex.test(text) || 
               numerosLetrasRegex.test(text);
    }

    // Manejo de Enter muy específico para evitar burbujeo hacia otros scripts
    $(document).on('keyup', '.cht_msg', function(event) {
        if (event.which === 13) {
            event.preventDefault();
            event.stopPropagation();
            event.stopImmediatePropagation();
            console.log('REDA Inbox: Enter detectado');
            $('.chat').first().trigger("click");
            return false;
        }
    });

    /**
     * Amplía la foto del avatar en un overlay (WhatsApp Style).
     */
    $(document).on('click', '.reda-chat-avatar-container', function(e) {
        e.preventDefault();
        e.stopPropagation();

        const $container = $(this);
        const propImg = $container.find('.reda-property-bg').attr('src');
        const guestImg = $container.find('.reda-user-avatar.guest').attr('src');
        const hostImg = $container.find('.reda-user-avatar.host').attr('src');

        // Poblar el overlay
        $('#zoom-prop-img').attr('src', propImg);
        $('#zoom-guest-img').attr('src', guestImg);
        $('#zoom-host-img').attr('src', hostImg);

        // Mostrar con animación
        $('#reda-chat-zoom-overlay').css('display', 'flex').addClass('active');
        $('body').css('overflow', 'hidden'); // Bloquear scroll
    });

    /**
     * Expande o contrae textos truncados al hacer clic.
     */
    $(document).on('click', '.reda-expandable-text', function(e) {
        e.preventDefault();
        e.stopPropagation();
        $(this).toggleClass('expanded');
    });

    // Cerrar el zoom
    $(document).on('click', '#reda-chat-zoom-overlay, #btn-close-reda-zoom', function(e) {
        if (e.target.id === 'reda-chat-zoom-overlay' || e.target.id === 'btn-close-reda-zoom' || $(e.target).hasClass('btn-close-zoom')) {
            $('#reda-chat-zoom-overlay').removeClass('active');
            setTimeout(() => {
                $('#reda-chat-zoom-overlay').hide();
                $('body').css('overflow', ''); // Restaurar scroll
            }, 300);
        }
    });

    /**
     * Sanea una cadena de texto para evitar inyecciones XSS básicas.
     * @param {string} string - La cadena a sanear.
     * @returns {string} La cadena saneada con entidades HTML.
     */
    function sanitize(string) {
        const symbols = {
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#x27;',
            "/": '&#x2F;',
        };
        const regex = /[&<>"'/]/ig;
        return string.replace(regex, (match) => (symbols[match]));
    }

    /**
     * Limpia de forma forzada cualquier backdrop huérfano o bloqueo de scroll residual
     * si no hay ningún modal interactivo visible en la pantalla.
     */
    function limpiarBackdropsResiduales() {
        const modalesAbiertos = $('.modal.show').not('#modal-notificacion');
        if (modalesAbiertos.length === 0) {
            $('.modal-backdrop').remove();
            $('body').removeClass('modal-open').css({
                'overflow': '',
                'padding-right': ''
            });
        }
    }

    // Control explícito de cierre para el modal de advertencia de privacidad
    $(document).on('click', '.btn-entendido-privacidad-reda, #modalAdvertenciaPrivacidadReda [data-dismiss="modal"], #modalAdvertenciaPrivacidadReda [data-bs-dismiss="modal"], #modalAdvertenciaPrivacidadReda .close', function(e) {
        e.preventDefault();
        sessionStorage.setItem('reda_aviso_privacidad_inbox_visto', 'true');
        $('#modalAdvertenciaPrivacidadReda').modal('hide');
        setTimeout(limpiarBackdropsResiduales, 250);
    });

    // Control explícito de cierre para el modal de datos sensibles
    $(document).on('click', '.btn-cerrar-modal-sensible, #modalAdvertenciaMensajeReda [data-dismiss="modal"], #modalAdvertenciaMensajeReda [data-bs-dismiss="modal"], #modalAdvertenciaMensajeReda .close', function(e) {
        e.preventDefault();
        $('#modalAdvertenciaMensajeReda').modal('hide');
        setTimeout(limpiarBackdropsResiduales, 250);
    });

    // Asegurar limpieza de scroll y backdrops al ocultarse los modales
    $(document).on('hidden.bs.modal', '#modalAdvertenciaPrivacidadReda, #modalAdvertenciaMensajeReda, #modal-notificacion', function () {
        setTimeout(limpiarBackdropsResiduales, 100);
    });

    /**
     * Sustituye visualmente el título original del Inbox por el encabezado común del área
     * de usuario y marca la página para aplicar el diseño compartido.
     */
    const aplicarDiseñoInbox = () => {
        const textoInbox = (clave) => (window.RedaAlojamientoJson || {})[clave] || clave;
        const tituloOriginal = $('.main-panel .list-bacground').first();
        const panel = tituloOriginal.closest('.main-panel');
        const pagina = tituloOriginal.closest('.margin-top-85');
        const contenedor = tituloOriginal.closest('.container-fluid');
        if (!tituloOriginal.length || !panel.length || !pagina.length || !contenedor.length) {
            console.error('No se pudo aplicar el diseño del Inbox: falta el contenedor original.');
            return;
        }
        pagina.addClass('reda-area-usuario-pagina reda-inbox-pagina');
        panel.addClass('reda-area-usuario');
        tituloOriginal.parent().addClass('reda-inbox-titulo-original');
        agregarEncabezadoArea(contenedor,
            textoInbox('Mensajes'), textoInbox('Conversa con anfitriones y huéspedes sobre tus reservas'));
    };

    $(document).ready(function() {
        aplicarDiseñoInbox();

        // 1. Reubicar modales y overlay directamente en <body> para evitar rupturas de stacking context en Bootstrap
        $('#modalAdvertenciaPrivacidadReda, #modalAdvertenciaMensajeReda, #reda-chat-zoom-overlay').appendTo('body');

        // 2. Procesar lista de conversaciones
        process();

        // 3. Limpieza preventiva inicial de posibles backdrops residuales
        limpiarBackdropsResiduales();

        // 4. Mostrar modal de advertencia de privacidad si no se ha mostrado en la sesión actual
        const advertenciaVista = sessionStorage.getItem('reda_aviso_privacidad_inbox_visto');
        if ($('#modalAdvertenciaPrivacidadReda').length && !advertenciaVista && !window.RedaAbreSolicitudInformacion) {
            setTimeout(() => {
                $('#modalAdvertenciaPrivacidadReda').modal({
                    backdrop: true,
                    keyboard: true,
                    show: true
                });
            }, 300);
        }
    });

})(jQuery);
