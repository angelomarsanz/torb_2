/**
 * Abre solicitudes autorizadas, muestra respuestas propias y permite enviar texto y archivos privados acumulativos.
 * El servidor comprueba de nuevo el destinatario y el plazo en cada operación.
 * Actualiza el chat al responder, controla la vigencia y devuelve al chat de mediación al cerrar.
 */
import { crearSelectorAdjuntosInformacion } from '../../general/selectorAdjuntosInformacion';

(function ($) {
    'use strict';

    /** Programa la retirada del botón al vencer, en la carga inicial y conversaciones dinámicas. */
    const prepararVigencias = () => {
        $('.reda-abrir-informacion[data-vigencia-segundos]').each(function () {
            const boton = this;
            if (boton.dataset.vigenciaInicializada) return;
            boton.dataset.vigenciaInicializada = '1';
            const vencimiento = Date.now() + Number(boton.dataset.vigenciaSegundos) * 1000;
            const verificar = () => {
                if (!boton.isConnected) return;
                const restante = vencimiento - Date.now();
                if (restante <= 0) $(boton).remove();
                else setTimeout(verificar, Math.min(restante, 2147483647));
            };
            verificar();
        });
    };

    /** Muestra un error del servidor sin interpretar HTML de terceros. */
    const mostrarError = (error) => {
        const trans = window.RedaAlojamientoJson || {};
        const mensaje = error.status === 413
            ? (trans["Los archivos superan el tamaño permitido por el servidor. Reduce su tamaño e inténtalo de nuevo."] || "Los archivos superan el tamaño permitido por el servidor. Reduce su tamaño e inténtalo de nuevo.")
            : (error.responseJSON?.mensaje_usuario || trans["No se pudo procesar la solicitud."] || "No se pudo procesar la solicitud.");
        window.RedaNotificaciones.notificar(trans["Información"] || "Información", $('<div>').text(mensaje).html(), 'error');
    };

    /** Presenta una página de respuestas propias sin interpretar el texto como HTML. */
    const renderizarRespuestas = (modal, datos) => {
        const trans = window.RedaAlojamientoJson || {};
        const lista = modal.find('.reda-respuestas-propias').empty();
        if (!datos.respuestas.length) {
            $('<p class="text-muted small"></p>').text(trans["Aún no ha enviado respuestas."] || "Aún no ha enviado respuestas.").appendTo(lista);
        }
        datos.respuestas.forEach(respuesta => {
            const tarjeta = $('<div class="border rounded p-2 mb-2"></div>').appendTo(lista);
            $('<small class="text-muted d-block"></small>').text(respuesta.fecha).appendTo(tarjeta);
            $('<p class="reda-respuesta-privada mb-1"></p>').text(respuesta.texto || '').appendTo(tarjeta);
            respuesta.archivos.forEach(archivo => {
                $('<a target="_blank" rel="noopener noreferrer" class="d-block"></a>')
                    .attr('href', APP_URL + '/reda/informacion-mediacion/archivo/' + encodeURIComponent(archivo.id))
                    .text(archivo.nombre).appendTo(tarjeta);
            });
        });
        modal.find('.reda-respuestas-pagina').text(datos.pagina + ' / ' + datos.ultima_pagina);
        modal.find('.reda-respuestas-anterior').prop('disabled', datos.pagina <= 1).data('pagina', datos.pagina - 1);
        modal.find('.reda-respuestas-siguiente').prop('disabled', datos.pagina >= datos.ultima_pagina).data('pagina', datos.pagina + 1);
    };

    /** Recupera el chat después de cerrar el formulario o el aviso de error. */
    const restaurarChat = (chat) => {
        if (!chat?.length) return;
        const notificacion = $('#modal-notificacion');
        if (notificacion.hasClass('show') || notificacion.data('bs.modal')?._isShown) {
            notificacion.one('hidden.bs.modal', () => chat.modal('show'));
        } else {
            chat.modal('show');
        }
    };

    /** Consulta la vigencia y presenta el formulario únicamente al destinatario. */
    const abrirSolicitud = async (id, chat = null) => {
        if (!/^[1-9]\d*$/.test(String(id))) return;
        const trans = window.RedaAlojamientoJson || {};
        window.RedaNotificaciones.esperar();
        try {
            const resultado = await $.ajax({ url: APP_URL + '/reda/informacion-mediacion/' + id, type: 'GET' });
            window.RedaNotificaciones.ocultar();
            setTimeout(() => {
                $('#reda-modal-cargar-informacion').remove();
                $('body').append(`
                    <div class="modal fade" id="reda-modal-cargar-informacion" tabindex="-1" role="dialog" aria-labelledby="reda-titulo-cargar-informacion" aria-hidden="true">
                      <div class="modal-dialog modal-dialog-centered" role="document"><div class="modal-content">
                        <form id="reda-form-cargar-informacion">
                          <div class="modal-header"><h5 class="modal-title" id="reda-titulo-cargar-informacion">${trans["Responder solicitud"] || "Responder solicitud"}</h5><button type="button" class="close" data-dismiss="modal" aria-label="Cerrar"><span aria-hidden="true">&times;</span></button></div>
                          <div class="modal-body">
                            <p class="reda-texto-solicitud"></p>
                            <p class="small text-muted reda-plazo-solicitud"></p>
                            <div class="reda-complementos mb-3"></div>
                            <h6>${trans["Sus respuestas anteriores"] || "Sus respuestas anteriores"}</h6>
                            <div class="reda-respuestas-propias"></div>
                            <div class="d-flex align-items-center mb-3">
                              <button type="button" class="btn btn-sm btn-outline-secondary reda-respuestas-anterior">${trans["Anterior"] || "Anterior"}</button>
                              <span class="reda-respuestas-pagina mx-2"></span>
                              <button type="button" class="btn btn-sm btn-outline-secondary reda-respuestas-siguiente">${trans["Siguiente"] || "Siguiente"}</button>
                            </div>
                            <label for="reda-respuesta-informacion">${trans["Información adicional"] || "Información adicional"}</label>
                            <textarea id="reda-respuesta-informacion" name="respuesta" class="form-control mb-3" maxlength="10000" rows="4"></textarea>
                            <input type="file" id="reda-archivos-solicitados" class="d-none reda-entrada-adjuntos" accept=".jpg,.jpeg,.png,.webp,.pdf" multiple>
                            <button type="button" class="btn btn-outline-success reda-adjuntar-informacion">${trans["Adjuntar archivos"] || "Adjuntar archivos"}</button>
                            <small class="text-muted d-block mt-2">${trans["Hasta 5 archivos JPG, PNG, WebP o PDF de 10 MB cada uno."] || "Hasta 5 archivos JPG, PNG, WebP o PDF de 10 MB cada uno."}</small>
                            <div class="reda-error-adjuntos text-danger mt-2" role="alert"></div>
                            <div class="reda-adjuntos-informacion mt-2"></div>
                          </div>
                          <div class="modal-footer"><button type="button" class="btn btn-secondary" data-dismiss="modal">${trans["Cancelar"] || "Cancelar"}</button><button type="submit" class="btn btn-success">${trans["Enviar respuesta"] || "Enviar respuesta"}</button></div>
                        </form>
                      </div></div>
                    </div>`);
                const modal = $('#reda-modal-cargar-informacion');
                const selectorAdjuntos = crearSelectorAdjuntosInformacion(modal);
                modal.on('hidden.bs.modal', () => {
                    selectorAdjuntos.limpiar();
                    restaurarChat(chat);
                });
                renderizarRespuestas(modal, resultado.respuesta);
                modal.find('.reda-respuestas-anterior, .reda-respuestas-siguiente').on('click', async function () {
                    window.RedaNotificaciones.esperar();
                    try {
                        const pagina = await $.ajax({ url: APP_URL + '/reda/informacion-mediacion/' + id, type: 'GET', data: { page: $(this).data('pagina') } });
                        renderizarRespuestas(modal, pagina.respuesta);
                        window.RedaNotificaciones.ocultar();
                    } catch (error) {
                        mostrarError(error);
                    }
                });
                modal.find('.reda-texto-solicitud').text(resultado.respuesta.solicitud);
                modal.find('.reda-plazo-solicitud').text((trans["Plazo hasta"] || "Plazo hasta") + ': ' + resultado.respuesta.vence_en);
                resultado.respuesta.archivos.forEach(archivo => {
                    $('<a target="_blank" rel="noopener" class="d-block"></a>')
                        .attr('href', APP_URL + '/reda/informacion-mediacion/archivo/' + encodeURIComponent(archivo.id))
                        .text(archivo.nombre).appendTo(modal.find('.reda-complementos'));
                });
                modal.find('form').on('submit', async function (evento) {
                    evento.preventDefault();
                    if (!this.elements.respuesta.value.trim() && !selectorAdjuntos.cantidad()) {
                        window.RedaNotificaciones.notificar(trans["Información"] || "Información", trans["Escriba una respuesta o adjunte un archivo."] || "Escriba una respuesta o adjunte un archivo.", 'error');
                        return;
                    }
                    const datos = new FormData(this);
                    selectorAdjuntos.agregarA(datos);
                    datos.append('_token', $('meta[name="csrf-token"]').attr('content'));
                    const boton = $(this).find('[type="submit"]').prop('disabled', true);
                    window.RedaNotificaciones.esperar();
                    try {
                        const respuesta = await $.ajax({ url: APP_URL + '/reda/informacion-mediacion/' + id + '/archivos', type: 'POST', data: datos, processData: false, contentType: false });
                        let falloActualizacion = false;
                        if (typeof window.RedaActualizarChatInformacion === 'function') {
                            try {
                                await window.RedaActualizarChatInformacion();
                            } catch (error) {
                                console.error('No se pudo actualizar el chat después de enviar la respuesta.', error);
                                falloActualizacion = true;
                            }
                        }
                        modal.modal('hide');
                        $('.reda-abrir-informacion').filter(function () {
                            return String($(this).data('solicitud')) === String(id);
                        }).text(trans["Agregar más información"] || "Agregar más información");
                        let mensaje = respuesta.mensaje_usuario;
                        if (respuesta.respuesta.correos_pendientes) mensaje += ' ' + (trans["El aviso por correo está pendiente; la alerta fue registrada."] || "El aviso por correo está pendiente; la alerta fue registrada.");
                        if (falloActualizacion) mensaje += ' ' + (trans["No se pudo actualizar el chat. Vuelva a abrir la conversación para ver su respuesta."] || "No se pudo actualizar el chat. Vuelva a abrir la conversación para ver su respuesta.");
                        window.RedaNotificaciones.notificar(trans["Información"] || "Información", $('<div>').text(mensaje).html(), 'exito');
                    } catch (error) {
                        boton.prop('disabled', false);
                        mostrarError(error);
                    }
                });
                modal.modal('show');
            }, 500);
        } catch (error) {
            mostrarError(error);
            restaurarChat(chat);
        }
    };

    $(document).on('click', '.reda-abrir-informacion', function (evento) {
        evento.preventDefault();
        const id = $(this).data('solicitud');
        if (!/^[1-9]\d*$/.test(String(id))) return;
        const chat = $(this).closest('#modal-mensajes-mediacion-reda');
        if (chat.hasClass('show')) {
            chat.one('hidden.bs.modal', () => abrirSolicitud(id, chat));
            chat.modal('hide');
        } else {
            abrirSolicitud(id);
        }
    });

    $(document).on('reda:mensajes-actualizados', prepararVigencias);
    $(function () {
        prepararVigencias();
        const parametros = new URLSearchParams(window.location.search);
        const id = parametros.get('solicitud_informacion');
        if (id) {
            window.RedaAbreSolicitudInformacion = true;
            parametros.delete('solicitud_informacion');
            const consulta = parametros.toString();
            window.history.replaceState(window.history.state, '', window.location.pathname + (consulta ? '?' + consulta : '') + window.location.hash);
            abrirSolicitud(id);
        }
    });
})(jQuery);
