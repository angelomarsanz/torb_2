/**
 * Script propiedad_detalle.js
 * 
 * Gestiona el sistema de reservación mediante modales y botones flotantes
 * en la vista de detalle de la propiedad (property.single).
 * 
 * Funcionalidades:
 * - Normaliza el avatar de la tarjeta resumen superior en dispositivos móviles.
 * - Oculta el sidebar de reserva (diseño original `.card` o rediseño `.sp-booking-card`).
 * - Presenta la tarifa base y la capacidad en una tarjeta informativa sin formulario.
 * - Inyecta un botón flotante responsivo y, en el rediseño de la ficha, un botón equivalente en la tarjeta lateral.
 * - Verifica reservas activas antes de permitir una nueva reservación.
 * - Cambia dinámicamente el botón a "Ver reserva" si ya existe una reservación.
 * - Evita acciones de reserva cuando la propiedad pertenece al usuario autenticado.
 * - Maneja disparadores por hash (#reservar) para integraciones externas.
 * - Consulta las fechas ocupadas de la propiedad antes de mostrar el calendario de reservas.
 * - Usa el calendario de Flatpickr también en móviles, incluso cuando no hay fechas ocupadas.
 * - Sincroniza las fechas seleccionadas en formato ISO con el cálculo de precios original.
 * - Evita que respuestas de cálculos anteriores muestren avisos para fechas no seleccionadas.
 * - Restablece el botón de envío al volver a la página desde el flujo de pago usando la caché del navegador.
 */

(function( $ ) {
    "use strict";

    const PropertyDetailReservation = {
        consultandoFechasOcupadas: false,
        vigilandoRespuestasPrecio: false,

        config: {
            formId: '#booking_form',
            sidebarContainerId: '#booking-price',
            // Tarjeta que contiene el sidebar: `.card` (diseño original) o `.sp-booking-card` (rediseño de la ficha)
            sidebarCardSelector: '.card, .sp-booking-card',
            modalId: '#modalReservar',
            modalBodyId: '#modalReservarBody',
            saveBtnId: '#save_btn',
            floatingBtnContainerClass: 'reda-btn-flotante-reserva',
            hashTrigger: '#reservar'
        },

        /**
         * Inicializa el módulo de reserva si el formulario existe en el DOM.
         */
        init: function() {
            this.normalizarTarjetaAnfitrion();

            if (!$(this.config.formId).length) return;

            console.log('REDA Property Detail: Inicializando sistema de reserva en modal');

            this.setupUI();
            if (window.RedaPropiedadEsPropia) return;
            this.checkActiveBookingStatus(); // Verificación proactiva para el botón flotante
            this.handleHash();
            this.bindEvents();
            this.vigilarRespuestasPrecio();
            this.restablecerEnvioAlRegresar();
        },

        /**
         * Añade clases del plugin a la tarjeta resumen y al avatar del anfitrión para aplicar estilos móviles.
         */
        normalizarTarjetaAnfitrion: function() {
            const tarjetaAnfitrion = document.querySelector(
                '#mainDiv #sideDiv > .d-flex.border.rounded-4.p-4.mt-4'
            );
            const imagenAnfitrion = tarjetaAnfitrion?.querySelector('.text-center > a > img.img-90x90');
            const contenedorAvatar = imagenAnfitrion?.closest('.text-center');

            if (!tarjetaAnfitrion || !imagenAnfitrion || !contenedorAvatar) return;

            tarjetaAnfitrion.classList.add('reda-property-host-summary');
            contenedorAvatar.classList.add('reda-property-host-avatar-wrapper');
            imagenAnfitrion.classList.add('reda-property-host-avatar');
        },

        /**
         * Presenta el resumen e inyecta el botón flotante solo si la propiedad no es propia.
         */
        setupUI: function() {
            const self = this;
            const $form = $(this.config.formId);
            const $sidebar = $(this.config.sidebarContainerId);

            this.mostrarResumenReserva($sidebar, $form);

            // 1. Ocultar sidebar original (agregando clase de SASS)
            $sidebar.closest(this.config.sidebarCardSelector).parent().addClass('hide-booking-sidebar');
            $sidebar.addClass('d-none');
            if (window.RedaPropiedadEsPropia) return;

            // 2. Determinar texto del botón según tipo de reserva
            const isInstant = $('#booking_type').val() === 'instant';
            const btnText = isInstant 
                ? (window.RedaAlojamientoJson["Reservar"] || "Reservar")
                : (window.RedaAlojamientoJson["Solicitud para reservar"] || "Solicitud para reservar");

            // 3. Inyectar botón flotante
            const floatingBtnHtml = `
                <div class="${this.config.floatingBtnContainerClass}">
                    <a href="javascript:void(0)" class="btn-flotante-inner" id="trigger-modal-reserva">
                        <i class="far fa-calendar-alt mr-2"></i>
                        <span>${btnText}</span>
                    </a>
                </div>
            `;
            $('body').append(floatingBtnHtml);

            // Rediseño de la ficha: botón en la tarjeta lateral que reutiliza el mismo flujo del botón flotante
            if ($sidebar.closest('.sp-booking-card').length) {
                $('.reda-resumen-reserva').first().append(`
                    <a href="javascript:void(0)" class="sp-btn-primary reda-resumen-reserva-cta">
                        <i class="far fa-calendar-alt mr-2"></i>
                        <span>${btnText}</span>
                    </a>
                `);
            }

            // Animación sutil de entrada mediante clase SASS
            setTimeout(() => {
                $(`.${this.config.floatingBtnContainerClass}`).addClass('is-visible');
            }, 100);

            // 4. Personalizar el botón de envío (que estará dentro del modal)
            const $saveBtn = $(this.config.saveBtnId);
            const enviarText = window.RedaAlojamientoJson["Enviar"] || "Enviar";

            $saveBtn.find('span:not(.display-off)').text(enviarText);
            $saveBtn.addClass('btn-enviar-latido');
        },

        /**
         * Reutiliza el precio formateado y la capacidad del formulario original sin duplicar sus controles.
         */
        mostrarResumenReserva: function($sidebar, $form) {
            // Rediseño de la ficha: .sp-price-amount; diseño original: .text-white dentro de #booking-banner
            const precio = ($sidebar.find('#booking-banner .sp-price-amount').first().text()
                || $sidebar.find('#booking-banner .row > .text-white').first().text()).trim();
            const capacidad = $form.find('#number_of_guests option').last().val();
            const $tarjeta = $sidebar.closest(this.config.sidebarCardSelector);

            if (!precio || !$tarjeta.length) {
                console.error('REDA Property Detail: No se encontró el precio o la tarjeta de reserva.');
                return;
            }

            const traducciones = window.RedaAlojamientoJson || {};
            const $resumen = $('<section class="reda-resumen-reserva"></section>');
            const $encabezado = $('<div class="reda-resumen-reserva-encabezado"></div>');
            $encabezado.append('<span class="reda-resumen-reserva-icono" aria-hidden="true"><i class="far fa-calendar-alt"></i></span>');
            $encabezado.append($('<h2></h2>').text(traducciones['Información para tu reserva'] || 'Información para tu reserva'));
            $resumen.append($encabezado);

            $resumen.append($('<p class="reda-resumen-reserva-etiqueta"></p>').text(traducciones['Tarifa base por noche'] || 'Tarifa base por noche'));
            $resumen.append($('<p class="reda-resumen-reserva-precio"></p>').text(precio));

            if (capacidad && Number.isInteger(Number(capacidad)) && Number(capacidad) > 0) {
                const $capacidad = $('<div class="reda-resumen-reserva-capacidad"></div>');
                $capacidad.append('<i class="fa fa-users" aria-hidden="true"></i>');
                $capacidad.append($('<span></span>').text(
                    (traducciones['Capacidad máxima'] || 'Capacidad máxima') + ': ' + capacidad
                    + ' ' + (Number(capacidad) === 1
                        ? (traducciones['huésped'] || 'huésped')
                        : (traducciones['huéspedes'] || 'huéspedes'))
                ));
                $resumen.append($capacidad);
            } else {
                console.error('REDA Property Detail: No se encontró una capacidad válida para el alojamiento.');
            }

            $resumen.append($('<p class="reda-resumen-reserva-nota"></p>').text(
                traducciones['La tarifa puede variar según las fechas y los cargos adicionales.']
                    || 'La tarifa puede variar según las fechas y los cargos adicionales.'
            ));

            $tarjeta.addClass('reda-resumen-reserva-tarjeta');
            $sidebar.before($resumen);
        },

        /**
         * Verifica proactivamente si el usuario ya tiene una reserva para esta propiedad
         * y actualiza el botón flotante si es necesario.
         */
        checkActiveBookingStatus: function() {
            if (!window.AuthCheck) return;

            const self = this;
            // REDA: Usamos el ID del input ya que el archivo original no tiene atributo 'name'
            const propertyId = String($('#property_id').val() || '');

            if (!propertyId) {
                console.warn('REDA Property Detail: No se pudo obtener el ID de la propiedad.');
                return;
            }

            $.ajax({
                url: `${window.APP_URL}/reda/bookings/check-active`,
                type: 'GET',
                success: function(data) {
                    if (data.success && data.respuesta?.properties?.[propertyId]) {
                        console.log('REDA Property Detail: Reserva activa detectada proactivamente para ID:', propertyId);
                        const verReservaText = (window.RedaAlojamientoJson && window.RedaAlojamientoJson["Ver reserva"]) || "Ver reserva";
                        const $btn = $('#trigger-modal-reserva');

                        // Cambiamos el texto e ícono
                        $btn.find('span').text(verReservaText);
                        $btn.find('i').removeClass('far fa-calendar-alt').addClass('far fa-calendar-check');

                        // Cambiamos el comportamiento: de disparar modal de reserva a disparar modal de detalles
                        $btn.addClass('btn-reda-ver-reserva-modal');
                        $btn.attr('data-property-id', propertyId);
                        $btn.attr('href', 'javascript:void(0)');
                        $btn.removeAttr('id'); // Quitamos el ID que dispara el modal de reserva normal

                        // El botón de la tarjeta lateral conserva su flujo (ejecutarAperturaSegura ya detecta la reserva activa)
                        const $cta = $('.reda-resumen-reserva-cta');
                        $cta.find('span').text(verReservaText);
                        $cta.find('i').removeClass('far fa-calendar-alt').addClass('far fa-calendar-check');
                    }
                }
            });
        },

        /**
         * Realiza la verificación AJAX estandarizada y procede a abrir el modal o mostrar detalles.
         */
        ejecutarAperturaSegura: function() {
            const self = this;
            const $form = $(this.config.formId);
            const $modalBody = $(this.config.modalBodyId);
            const $modal = $(this.config.modalId);

            if (window.AuthCheck) {
                const propertyId = String($('#property_id').val() || '');

                if (window.RedaNotificaciones && typeof window.RedaNotificaciones.esperar === 'function') {
                    window.RedaNotificaciones.esperar();
                }

                $.ajax({
                    url: `${window.APP_URL}/reda/bookings/check-active`,
                    type: 'GET',
                    success: function(data) {
                        // REDA: Ocultamos el loader inmediatamente al recibir respuesta
                        if (window.RedaNotificaciones && typeof window.RedaNotificaciones.ocultar === 'function') {
                            window.RedaNotificaciones.ocultar();
                        }

                        if (data.success && data.respuesta?.properties?.[propertyId]) {
                            // Si ya tiene reserva, disparamos el modal de detalles manualmente
                            const $tempBtn = $('<a class="btn-reda-ver-reserva-modal d-none"></a>')
                                .attr('data-property-id', propertyId)
                                .appendTo('body');
                            
                            setTimeout(() => {
                                $tempBtn.trigger('click');
                                $tempBtn.remove();
                            }, 100);

                        } else {
                            // Esperamos un momento para que el backdrop del loader se limpie antes de abrir el nuevo modal
                            setTimeout(() => {
                                self.mostrarModalFinal($form, $modalBody, $modal);
                            }, 600);
                        }
                    },
                    error: function() {
                        if (window.RedaNotificaciones && typeof window.RedaNotificaciones.ocultar === 'function') {
                            window.RedaNotificaciones.ocultar();
                        }
                        setTimeout(() => {
                            self.mostrarModalFinal($form, $modalBody, $modal);
                        }, 600);
                    }
                });
            } else {
                this.mostrarModalFinal($form, $modalBody, $modal);
            }
        },

        /**
         * Consulta los intervalos ocupados antes de abrir el modal para evitar ofrecer fechas reservadas.
         */
        mostrarModalFinal: function($form, $modalBody, $modal) {
            const self = this;
            const idPropiedad = $('#property_id').val();
            const mensajeError = (window.RedaAlojamientoJson && window.RedaAlojamientoJson["No fue posible consultar las fechas disponibles. Inténtelo de nuevo."])
                || "No fue posible consultar las fechas disponibles. Inténtelo de nuevo.";

            if (!idPropiedad) {
                this.notificarErrorFechasOcupadas(mensajeError);
                return;
            }
            if (this.consultandoFechasOcupadas) return;

            this.consultandoFechasOcupadas = true;
            if (window.RedaNotificaciones && typeof window.RedaNotificaciones.esperar === 'function') {
                window.RedaNotificaciones.esperar();
            }

            $.ajax({
                url: `${window.APP_URL}/reda/bookings/fechas-ocupadas/${encodeURIComponent(idPropiedad)}`,
                type: 'GET'
            }).done(function(data) {
                if (!data || !data.success || !Array.isArray(data.respuesta)) {
                    if (window.RedaNotificaciones && typeof window.RedaNotificaciones.ocultar === 'function') {
                        window.RedaNotificaciones.ocultar();
                    }
                    setTimeout(() => self.notificarErrorFechasOcupadas(mensajeError), 500);
                    return;
                }

                if (window.RedaNotificaciones && typeof window.RedaNotificaciones.ocultar === 'function') {
                    window.RedaNotificaciones.ocultar();
                }
                setTimeout(() => {
                    self.prepararModalReserva($form, $modalBody, $modal, data.respuesta);
                }, 600);
            }).fail(function(xhr) {
                if (window.RedaNotificaciones && typeof window.RedaNotificaciones.ocultar === 'function') {
                    window.RedaNotificaciones.ocultar();
                }

                const respuestaServidor = xhr.responseJSON || {};
                setTimeout(() => {
                    self.notificarErrorFechasOcupadas(respuestaServidor.mensaje_usuario || mensajeError);
                }, 500);
            }).always(function() {
                self.consultandoFechasOcupadas = false;
            });
        },

        /**
         * Muestra un error de consulta de disponibilidad sin abrir el formulario con datos incompletos.
         */
        notificarErrorFechasOcupadas: function(mensaje) {
            const titulo = (window.RedaAlojamientoJson && window.RedaAlojamientoJson["Error"]) || "Error";
            const mensajeSeguro = $('<div>').text(mensaje).html();

            if (window.RedaNotificaciones && typeof window.RedaNotificaciones.notificar === 'function') {
                window.RedaNotificaciones.notificar(titulo, mensajeSeguro, 'error');
                return;
            }

            window.alert(mensaje);
        },

        /**
         * Inserta el formulario y abre Flatpickr en la primera fecha libre, también en móviles;
         * inicia la salida vacía y sincroniza fechas ISO con el core.
         */
        prepararModalReserva: function($form, $modalBody, $modal, fechasOcupadas) {
            const self = this;
            if (!$modalBody.find(this.config.formId).length) {
                $modalBody.append($form);
                $form.removeClass('d-none').show();
            }

            // El core puede dejar resultados de un cálculo hecho con las fechas predeterminadas de la página.
            this.limpiarEstadoPrecios();
            $('#endDate').val('');

            // 1. Inhibir/Desactivar el daterangepicker original del core para evitar interferencias
            const $daterangeBtn = $('#daterange-btn');
            if ($daterangeBtn.length) {
                $daterangeBtn.off('.daterangepicker');
                if ($daterangeBtn.data('daterangepicker')) {
                    console.log('REDA: Desactivando e inhibiendo daterangepicker original');
                    $daterangeBtn.data('daterangepicker').remove();
                }
            }

            // 2. Inyectar nuestros nuevos inputs de fecha si no existen en el formulario
            if (!$form.find('.reda-new-daterange-container').length) {
                console.log('REDA: Inyectando nuevos inputs de fecha compatibles con Flatpickr');
                const checkInLabel = (window.RedaAlojamientoJson && window.RedaAlojamientoJson["Llegada"]) || "Llegada";
                const checkOutLabel = (window.RedaAlojamientoJson && window.RedaAlojamientoJson["Salida"]) || "Salida";

                const newDaterangeHtml = `
                    <div class="row p-2 reda-new-daterange-container">
                        <div class="col-6 p-0">
                            <label>${checkInLabel}</label>
                            <div class="mr-2">
                                <input class="form-control reda-flatpickr-input" id="new_startDate" placeholder="dd-mm-yyyy" type="text" readonly required>
                            </div>
                        </div>
                        <div class="col-6 p-0">
                            <label>${checkOutLabel}</label>
                            <div class="ml-2">
                                <input class="form-control reda-flatpickr-input" id="new_endDate" placeholder="dd-mm-yyyy" type="text" readonly required>
                            </div>
                        </div>
                    </div>
                `;
                // Insertamos justo después del daterange-btn original (el cual estará oculto por CSS)
                $('#daterange-btn').after(newDaterangeHtml);
            }

            // 3. Inicializar Flatpickr en los nuevos inputs de la modal
            /**
             * Convierte una fecha ISO del servidor a una fecha local sin desplazamientos de zona horaria.
             */
            const crearFechaLocal = function(fechaISO) {
                const [anio, mes, dia] = fechaISO.split('-').map(Number);
                return new Date(anio, mes - 1, dia);
            };

            /**
             * Calcula la primera fecha libre desde hoy.
             */
            const obtenerPrimeraFechaDisponible = function() {
                const primeraFecha = new Date();
                primeraFecha.setHours(0, 0, 0, 0);

                let seMovioFecha = true;
                while (seMovioFecha) {
                    seMovioFecha = false;

                    fechasOcupadas.forEach(function(rango) {
                        const inicioOcupado = crearFechaLocal(rango.from);
                        const finOcupado = crearFechaLocal(rango.to);

                        if (primeraFecha >= inicioOcupado && primeraFecha <= finOcupado) {
                            primeraFecha.setTime(finOcupado.getTime());
                            primeraFecha.setDate(primeraFecha.getDate() + 1);
                            seMovioFecha = true;
                        }
                    });
                }

                return primeraFecha;
            };

            /**
             * Deshabilita una salida solo cuando la estancia elegida se cruza con una noche ocupada.
             */
            const salidaCruzaFechaOcupada = function(fechaSalida) {
                const fechaLlegada = window.redaFpCheckIn?.selectedDates[0];
                if (!fechaLlegada) return false;

                return fechasOcupadas.some(function(rango) {
                    const inicioOcupado = crearFechaLocal(rango.from);
                    const finOcupado = crearFechaLocal(rango.to);
                    return fechaLlegada <= finOcupado && fechaSalida > inicioOcupado;
                });
            };
            const primeraFechaDisponible = obtenerPrimeraFechaDisponible();

            // Destruir instancias previas para evitar duplicidad de elementos/eventos al abrir varias veces
            if (window.redaFpCheckIn && typeof window.redaFpCheckIn.destroy === 'function') {
                window.redaFpCheckIn.destroy();
            }
            if (window.redaFpCheckOut && typeof window.redaFpCheckOut.destroy === 'function') {
                window.redaFpCheckOut.destroy();
            }

            // Inicializar llegada (Check-In)
            window.redaFpCheckIn = flatpickr("#new_startDate", {
                dateFormat: "d-m-Y",
                minDate: primeraFechaDisponible,
                locale: "es",
                disableMobile: true,
                disable: fechasOcupadas,
                defaultDate: primeraFechaDisponible,
                onReady: function(selectedDates, dateStr, instance) {
                    instance.calendarContainer.classList.add('reda-flatpickr-calendario-reserva');
                },
                onChange: function(selectedDates, dateStr, instance) {
                    if (selectedDates[0]) {
                        console.log('REDA Flatpickr: Fecha de llegada cambiada a:', dateStr);
                        // Enviar ISO al core para evitar ambigüedades con el formato regional configurado.
                        $("#startDate").val(instance.formatDate(selectedDates[0], "Y-m-d"));

                        // Configurar la fecha mínima de salida (Checkout) para el día siguiente
                        const nextDay = new Date(selectedDates[0]);
                        nextDay.setDate(nextDay.getDate() + 1);
                        window.redaFpCheckOut.set("minDate", nextDay);
                        window.redaFpCheckOut.set("disable", [salidaCruzaFechaOcupada]);

                        // Limpiar la salida si queda antes de la llegada o se cruza con una reserva.
                        const fechaSalidaActual = window.redaFpCheckOut.selectedDates[0];
                        if (fechaSalidaActual && (
                            fechaSalidaActual <= selectedDates[0] ||
                            salidaCruzaFechaOcupada(fechaSalidaActual)
                        )) {
                            window.redaFpCheckOut.clear();
                            $("#endDate").val("");
                        }

                        if ($("#endDate").val()) {
                            self.recargarPrecios();
                        } else {
                            self.limpiarEstadoPrecios();
                        }
                    }
                }
            });
            $("#startDate").val(
                window.redaFpCheckIn.formatDate(primeraFechaDisponible, "Y-m-d")
            );
            if (!window.redaFpCheckIn.selectedDates[0]) {
                $("#startDate").val("");
            }

            // Establecer fecha mínima inicial para el Checkout basada en el Check-In seleccionado
            const minCheckOutDate = window.redaFpCheckIn.selectedDates[0]
                ? new Date(window.redaFpCheckIn.selectedDates[0].getTime() + 86400000)
                : "today";

            // Inicializar salida (Check-Out)
            window.redaFpCheckOut = flatpickr("#new_endDate", {
                dateFormat: "d-m-Y",
                minDate: minCheckOutDate,
                locale: "es",
                disableMobile: true,
                disable: [salidaCruzaFechaOcupada],
                defaultDate: "",
                onReady: function(selectedDates, dateStr, instance) {
                    instance.calendarContainer.classList.add('reda-flatpickr-calendario-reserva');
                },
                onChange: function(selectedDates, dateStr, instance) {
                    if (selectedDates[0]) {
                        console.log('REDA Flatpickr: Fecha de salida cambiada a:', dateStr);
                        // Enviar ISO al core para que respete la fecha sin depender de su formato regional.
                        $("#endDate").val(instance.formatDate(selectedDates[0], "Y-m-d"));

                        // Forzar el recálculo de precios del core
                        self.recargarPrecios();
                    }
                }
            });
            // Sincronizar el minDate del checkout inicialmente
            if (window.redaFpCheckIn.selectedDates[0]) {
                const nextDay = new Date(window.redaFpCheckIn.selectedDates[0]);
                nextDay.setDate(nextDay.getDate() + 1);
                window.redaFpCheckOut.set("minDate", nextDay);
            }

            // 4. Ocultar el selector de huéspedes original del core e inyectar el desglose de Adultos y Niños
            const $guestSelect = $form.find('#number_of_guests');
            // `.row` en el diseño original; `.sp-field-row` en el rediseño de la ficha
            const $originalGuestRow = $guestSelect.closest('.row, .sp-field-row');
            $originalGuestRow.addClass('d-none');

            if (!$form.find('.reda-new-guests-container').length) {
                console.log('REDA: Inyectando nuevos selectores de Adulto(s) y Niño(s)');
                const adultosLabel = (window.RedaAlojamientoJson && window.RedaAlojamientoJson["Adulto(s)"]) || "Adulto(s)";
                const ninosLabel = (window.RedaAlojamientoJson && window.RedaAlojamientoJson["Niño(s)"]) || "Niño(s)";

                // Capacidad máxima de la propiedad obtenida del último option del select original
                const maxCapacidad = parseInt($guestSelect.find('option').last().val()) || 1;
                const initialGuests = parseInt($guestSelect.val()) || 1;

                const newGuestsHtml = `
                    <div class="row p-2 reda-new-guests-container">
                        <div class="col-6 p-0">
                            <label class="font-weight-600 text-uppercase text-13">${adultosLabel}</label>
                            <div class="mr-2">
                                <select id="reda_adultos" name="adultos" class="form-control reda-flatpickr-input" style="height: 45px; border-radius: 8px;">
                                </select>
                            </div>
                        </div>
                        <div class="col-6 p-0">
                            <label class="font-weight-600 text-uppercase text-13">${ninosLabel}</label>
                            <div class="ml-2">
                                <select id="reda_ninos" name="ninos" class="form-control reda-flatpickr-input" style="height: 45px; border-radius: 8px;">
                                </select>
                            </div>
                        </div>
                    </div>
                `;

                $originalGuestRow.after(newGuestsHtml);

                const sincronizarHuespedes = function(adultosSel, ninosSel) {
                    adultosSel = parseInt(adultosSel) || 1;
                    ninosSel = parseInt(ninosSel) || 0;

                    // Ajustar si la suma excede la capacidad máxima
                    if (adultosSel + ninosSel > maxCapacidad) {
                        ninosSel = Math.max(0, maxCapacidad - adultosSel);
                    }

                    // Opciones de Adultos: mínimo 1, máximo maxCapacidad - ninosSel
                    const maxAdultos = Math.max(1, maxCapacidad - ninosSel);
                    let optAdultos = '';
                    for (let i = 1; i <= maxCapacidad; i++) {
                        if (i <= maxAdultos) {
                            optAdultos += `<option value="${i}" ${i === adultosSel ? 'selected' : ''}>${i}</option>`;
                        }
                    }
                    $('#reda_adultos').html(optAdultos);

                    // Opciones de Niños: mínimo 0, máximo maxCapacidad - adultosSel
                    const maxNinos = Math.max(0, maxCapacidad - adultosSel);
                    let optNinos = '';
                    for (let i = 0; i <= maxCapacidad - 1; i++) {
                        if (i <= maxNinos) {
                            optNinos += `<option value="${i}" ${i === ninosSel ? 'selected' : ''}>${i}</option>`;
                        }
                    }
                    $('#reda_ninos').html(optNinos);

                    const total = adultosSel + ninosSel;
                    $guestSelect.val(total);
                };

                sincronizarHuespedes(initialGuests, 0);

                $(document).off('change', '#reda_adultos').on('change', '#reda_adultos', function() {
                    const ad = parseInt($(this).val()) || 1;
                    const ni = parseInt($('#reda_ninos').val()) || 0;
                    sincronizarHuespedes(ad, ni);
                    self.recargarPrecios();
                });

                $(document).off('change', '#reda_ninos').on('change', '#reda_ninos', function() {
                    const ad = parseInt($('#reda_adultos').val()) || 1;
                    const ni = parseInt($(this).val()) || 0;
                    sincronizarHuespedes(ad, ni);
                    self.recargarPrecios();
                });
            }

            $modal.modal('show');
        },

        /**
         * Invoca de manera segura la función global de recálculo de precios del core del sistema (Laravel/vRent).
         */
        recargarPrecios: function() {
            if (typeof window.price_calculation === 'function') {
                window.price_calculation('', '', '');
            } else if (typeof price_calculation === 'function') {
                price_calculation('', '', '');
            } else {
                console.warn('REDA: No se detectó la función global price_calculation en la ventana.');
            }
        },

        /**
         * Oculta resultados anteriores hasta que exista un rango completo seleccionado.
         */
        limpiarEstadoPrecios: function() {
            const $form = $(this.config.formId);
            $form.find('#book_it_disabled, #minimum_disabled, .booking-subtotal, .book_btn').addClass('d-none');
            $form.find('#book_it_disabled_message, #minimum_disabled_message').empty();
            $form.find('.append_date').remove();
        },

        /**
         * Descarta respuestas iniciadas con fechas distintas a las que el huésped tiene seleccionadas.
         */
        vigilarRespuestasPrecio: function() {
            if (this.vigilandoRespuestasPrecio) return;
            this.vigilandoRespuestasPrecio = true;

            const self = this;
            $(document).on('ajaxComplete.redaDisponibilidadReserva', function(evento, xhr, configuracion) {
                const urlCalculoPrecios = typeof getPriceURL !== 'undefined' ? getPriceURL : '';
                if (
                    !urlCalculoPrecios ||
                    configuracion.url !== urlCalculoPrecios ||
                    !$(self.config.formId).closest(self.config.modalId).length
                ) {
                    return;
                }

                let llegadaSolicitud;
                let salidaSolicitud;
                if (typeof configuracion.data === 'string') {
                    const parametrosSolicitud = new URLSearchParams(configuracion.data);
                    llegadaSolicitud = parametrosSolicitud.get('checkin');
                    salidaSolicitud = parametrosSolicitud.get('checkout');
                } else {
                    llegadaSolicitud = configuracion.data?.checkin;
                    salidaSolicitud = configuracion.data?.checkout;
                }
                if (!llegadaSolicitud || !salidaSolicitud) return;

                const llegadaActual = $('#startDate').val();
                const salidaActual = $('#endDate').val();
                if (
                    llegadaSolicitud === llegadaActual &&
                    salidaSolicitud === salidaActual
                ) {
                    return;
                }

                if (salidaActual) {
                    self.recargarPrecios();
                } else {
                    self.limpiarEstadoPrecios();
                }
            });
        },

        /**
         * Reactiva el botón y oculta el spinner cuando el navegador restaura la página desde BFCache.
         */
        restablecerEnvioAlRegresar: function() {
            const botonEnviar = document.querySelector(this.config.saveBtnId);
            if (!botonEnviar) return;

            window.addEventListener('pageshow', function(evento) {
                if (!evento.persisted) return;

                botonEnviar.disabled = false;
                const indicadorEspera = botonEnviar.querySelector('.spinner');
                if (indicadorEspera) {
                    indicadorEspera.classList.add('d-none');
                }
            });
        },

        /**
         * Maneja el disparador por hash (#reservar) en la URL.
         */
        handleHash: function() {
            if (window.location.hash === this.config.hashTrigger) {
                if (!window.AuthCheck) {
                    const slug = window.location.pathname.split('/').pop();
                    window.location.href = `${window.APP_URL}/reda/auth-reserve/${slug}`;
                    return;
                }

                setTimeout(() => {
                    this.ejecutarAperturaSegura();
                }, 500);
            }
        },

        /**
         * Asocia los eventos de clic y cambios de estado.
         */
        bindEvents: function() {
            const self = this;

            $(document).on('click', '#trigger-modal-reserva, .reda-resumen-reserva-cta', function(e) {
                e.preventDefault();

                if (!window.AuthCheck) {
                    const slug = window.location.pathname.split('/').pop();
                    window.location.href = `${window.APP_URL}/reda/auth-reserve/${slug}`;
                    return;
                }

                self.ejecutarAperturaSegura();
            });

            $(window).on('hashchange', function() {
                self.handleHash();
            });
        }
    };

    $(function() {
        PropertyDetailReservation.init();
    });

})(jQuery);
