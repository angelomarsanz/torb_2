/**
 * Identifica el método bancario de demostración en el detalle administrativo de una reserva.
 */
(( $ ) => {
    'use strict';

    /** Conserva el método del núcleo y agrega el subtipo ficticio cuando existe. */
    $(function () {
        const metodo = window.RedaMetodoPagoDemostracion;
        if (!['transferencia', 'pago_movil'].includes(metodo)) return;
        const traducciones = window.RedaAlojamientoJson || {};
        const clave = metodo === 'pago_movil' ? 'Pago móvil Venezuela' : 'Transferencia bancaria nacional';
        const $campo = $('.settings-field-row').filter(function () {
            return $(this).find('.settings-field-label').first().text().trim() === 'Payment Method';
        }).first().find('.settings-field-input').first();
        if (!$campo.length) {
            console.error('No se encontró el método de pago en el detalle administrativo.');
            return;
        }
        $campo.append($('<div class="text-warning fw-bold mt-1"></div>')
            .text(`${traducciones[clave] || clave} — ${traducciones['Pago de demostración'] || 'Pago de demostración'}`));
    });
})(jQuery);
