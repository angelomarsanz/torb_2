/**
 * Archivo: packages/Reda/RedaAlojamiento/resources/js/admin/vistas/pagos_manuales/formularioPagoManual.js
 *
 * Descripción:
 * Comportamiento del formulario de configuración de los medios de pago de confirmación manual en el
 * administrador (Pago Móvil, etc.), que se carga dentro del modal del listado de addons. Muestra la
 * previsualización inmediata de la imagen elegida (QR o logo) y restablece la imagen actual si se
 * descarta la selección. Los eventos son delegados porque el formulario se inserta dinámicamente.
 *
 * Funciones contenidas:
 * - mostrarVistaPrevia($contenedor, archivo): Muestra una imagen local elegida o restaura la original.
 */

(function ($) {
    "use strict";

    const selectorContenedor = '.reda-pm-archivo';

    /**
     * Actualiza la vista previa de un campo de imagen.
     *
     * @param {jQuery} $contenedor - Contenedor .reda-pm-archivo del campo.
     * @param {File|undefined} archivo - Archivo elegido; si no hay, se restaura la imagen original.
     * @returns {void}
     */
    const mostrarVistaPrevia = ($contenedor, archivo) => {
        const $vista = $contenedor.find('.reda-pm-archivo__vista');
        const original = $vista.data('original') || '';

        if (archivo && archivo.type && archivo.type.startsWith('image/')) {
            $vista.attr('src', URL.createObjectURL(archivo)).show();
        } else if (original) {
            $vista.attr('src', original).show();
        } else {
            $vista.removeAttr('src').hide();
        }
    };

    $(document).on('change', `${selectorContenedor} input[type="file"]`, function () {
        const $contenedor = $(this).closest(selectorContenedor);
        mostrarVistaPrevia($contenedor, this.files && this.files[0]);
        // Elegir una imagen nueva sustituye a la actual: la casilla de eliminar deja de aplicar.
        if (this.files && this.files[0]) {
            $contenedor.find('input[type="checkbox"]').prop('checked', false);
            $contenedor.find('.reda-pm-archivo__vista').css('opacity', 1);
        }
    });

    $(document).on('change', `${selectorContenedor} input[type="checkbox"]`, function () {
        const $contenedor = $(this).closest(selectorContenedor);
        $contenedor.find('.reda-pm-archivo__vista').css('opacity', this.checked ? 0.35 : 1);
        if (this.checked) {
            $contenedor.find('input[type="file"]').val('');
        }
    });
})(jQuery);
