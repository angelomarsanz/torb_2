/**
 * Archivo: packages/Reda/RedaAlojamiento/resources/js/vistas/pago/frontend/pagosManuales.js
 *
 * Descripción:
 * Comportamiento de la pantalla de pago de los medios de confirmación manual (Pago Móvil, Binance USDT,
 * Transferencia Bancaria): permite copiar al portapapeles los datos del destinatario (teléfono, documento, etc.)
 * mediante los botones con el atributo data-reda-copiar. No realiza peticiones AJAX.
 *
 * Funciones contenidas:
 * - copiarTexto(texto): Copia un texto con la API del portapapeles o con un método alterno compatible.
 * - confirmarCopiado($boton): Muestra "Copiado" en el botón durante un instante.
 */

(function ($) {
    "use strict";

    /**
     * Copia un texto al portapapeles. Usa la API moderna cuando está disponible y un campo temporal si no.
     *
     * @param {string} texto - Texto a copiar.
     * @returns {Promise<void>} Se resuelve cuando el texto fue copiado.
     */
    const copiarTexto = (texto) => {
        if (navigator.clipboard && window.isSecureContext) {
            return navigator.clipboard.writeText(texto);
        }

        return new Promise((resolve, reject) => {
            const $temporal = $('<textarea readonly></textarea>')
                .css({ position: 'fixed', top: '-1000px', opacity: 0 })
                .val(texto)
                .appendTo('body');
            $temporal[0].select();
            try {
                document.execCommand('copy') ? resolve() : reject(new Error('copy'));
            } catch (error) {
                reject(error);
            } finally {
                $temporal.remove();
            }
        });
    };

    /**
     * Muestra brevemente la confirmación de copiado en el botón y luego restablece su contenido.
     *
     * @param {jQuery} $boton - Botón que se pulsó.
     * @returns {void}
     */
    const confirmarCopiado = ($boton) => {
        const textoOriginal = $boton.html();
        const textoCopiado = window.RedaAlojamientoJson["Copiado"] || "Copiado";
        $boton.html(`<i class="fas fa-check"></i> ${textoCopiado}`).addClass('copiado');
        setTimeout(() => $boton.html(textoOriginal).removeClass('copiado'), 1500);
    };

    $(function () {
        $(document).on('click', '[data-reda-copiar]', function (e) {
            e.preventDefault();
            const $boton = $(this);
            copiarTexto(String($boton.data('reda-copiar')))
                .then(() => confirmarCopiado($boton))
                .catch(() => console.error('No se pudo copiar el dato al portapapeles.'));
        });
    });
})(jQuery);
