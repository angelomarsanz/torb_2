/**
 * Adapta el índice de negocios al área de usuario y conserva la eliminación
 * y las acciones originales de cada tarjeta.
 */
import { eliminarExperiencia } from './eliminarExperiencia.js';
import { agregarBarraMovilUsuario, agregarEncabezadoArea } from '../../general/navegacionUsuario.js';

/** Identifica la barra del listado y adapta su encabezado y tarjetas sin afectar el menú. */
const organizarNegociosUsuario = () => {
    const barra = $('.main-panel .list-bacground').filter(function () {
        return $(this).find('a[href*="/reda/negocios/crear-experiencia"]').length > 0;
    }).first();
    const botonCrear = barra.find('a[href*="/reda/negocios/crear-experiencia"]').first();
    const panel = barra.closest('.main-panel');
    const pagina = panel.closest('.margin-top-85');
    const contenido = barra.closest('.container-fluid');
    if (!botonCrear.length || !barra.length || !panel.length || !pagina.length || !contenido.length) {
        console.error('No se pudo preparar el diseño de negocios: faltan elementos del listado original.');
        return;
    }

    const texto = (clave) => (window.RedaAlojamientoJson || {})[clave] || clave;
    pagina.addClass('reda-area-usuario-pagina');
    panel.addClass('reda-area-usuario reda-negocios-usuario');
    barra.addClass('reda-alojamientos-usuario__filtro reda-negocios-usuario__barra');
    botonCrear.addClass('reda-area-usuario__boton reda-negocios-usuario__crear');
    contenido.find('.btn-eliminar-experiencia').each(function () {
        const tarjeta = $(this).closest('.card');
        const fila = tarjeta.find('.card-body > .row').first();
        tarjeta.addClass('reda-area-usuario__tarjeta reda-negocios-usuario__tarjeta');
        fila.children('div').eq(0).addClass('reda-negocios-usuario__imagen');
        fila.children('div').eq(1).addClass('reda-negocios-usuario__datos');
        fila.children('div').eq(2).addClass('reda-negocios-usuario__acciones');
    });

    agregarEncabezadoArea(contenido, texto('Mis negocios'), texto('Administra tus negocios, productos y servicios'));
    agregarBarraMovilUsuario(pagina);
};

(function( $ ) {
  "use strict";
  const containerId = '#index_experiencias';
  if ($(containerId).length || $('.btn-eliminar-experiencia').length) {
    console.log('Script para "Index Experiencias" cargado revisión 07-07-2026.');
    $(function() {
        organizarNegociosUsuario();

        $(document).on('click', '.btn-eliminar-experiencia', async function(e) {
            e.preventDefault();

            const id = $(this).data('id');
            const btn = $(this);

            // Corregido: Usar window.RedaAlojamiento que es lo que envía Blade
            const messages = window.RedaAlojamiento || {};
            const mensajeConfirmacion = messages["¿Estás seguro de que deseas eliminar este negocio? Esta acción borrará todas las fotos, actividades y registros relacionados de forma permanente."] || "¿Estás seguro de que deseas eliminar este negocio? Esta acción borrará todas las fotos, actividades y registros relacionados de forma permanente.";

            if (confirm(mensajeConfirmacion)) {
                btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i>');
                const respuestaEliminarExperiencia = await eliminarExperiencia(id);
                if (respuestaEliminarExperiencia.success) {
                    // Animación para remover la tarjeta de la vista
                    btn.closest('.col-md-12').fadeOut(500, function() {
                        $(this).remove();
                    });
                } else {
                    alert(respuestaEliminarExperiencia.mensaje_usuario);
                    btn.prop('disabled', false).html('<i class="fa fa-trash"></i>');
                }
            }
        });
    });
  }
})(jQuery);
