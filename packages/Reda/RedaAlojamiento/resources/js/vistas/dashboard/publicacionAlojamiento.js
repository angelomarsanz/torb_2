/**
 * Adapta la creación y los pasos originales de un alojamiento al área de usuario,
 * conservando formularios, navegación, validaciones y controles existentes.
 */
import { agregarBarraMovilUsuario, agregarEncabezadoArea } from '../../general/navegacionUsuario.js';

/** Asocia las etiquetas originales con los campos de creación y datos básicos. */
const asociarEtiquetas = (formulario) => {
    formulario.find('.form-group').each(function (indice) {
        const grupo = $(this);
        const etiqueta = grupo.children('label[for]').first();
        const campo = grupo.children('input:not([type="hidden"]), select, textarea').first();
        if (!etiqueta.length || !campo.length) return;

        const identificador = campo.attr('id') || `reda-publicacion-campo-${indice}`;
        campo.attr('id', identificador);
        etiqueta.attr('for', identificador);
    });
};

/** Presenta el formulario de creación sin reemplazar ninguno de sus campos. */
const organizarCreacion = (formulario, panel) => {
    panel.addClass('reda-publicacion--crear');
    panel.children('h3, p, form').wrapAll('<div class="reda-publicacion__introduccion reda-area-usuario__tarjeta"></div>');
    asociarEtiquetas(formulario);
};

/** Adapta el menú de pasos y los paneles existentes de edición del alojamiento. */
const organizarPasos = (pasos, panel) => {
    const columnaPasos = pasos.parent();
    const columnaContenido = columnaPasos.next();
    const fila = columnaPasos.parent();
    if (!columnaContenido.length || !fila.is(panel.children('.row'))) {
        console.error('No se pudo preparar la publicación: falta el contenido original de los pasos.');
        return false;
    }

    fila.addClass('reda-publicacion__distribucion');
    columnaPasos.addClass('reda-publicacion__columna-pasos');
    columnaContenido.addClass('reda-publicacion__contenido');
    pasos.addClass('reda-publicacion__pasos').attr({
        'aria-label': (window.RedaAlojamientoJson || {})['Pasos del alojamiento'] || 'Pasos del alojamiento',
        tabindex: '0'
    });
    const activo = pasos.find('a.active-side').first();
    activo.attr('aria-current', 'step');
    pasos.after($('<p class="reda-publicacion__ayuda-pasos"></p>').text(
        (window.RedaAlojamientoJson || {})['Desliza para ver las demás opciones'] || 'Desliza para ver las demás opciones'
    ));
    columnaContenido.find('form > .border, form > .row > .border').addClass('reda-publicacion__seccion');
    columnaContenido.children('.row.border').addClass('reda-publicacion__seccion');
    asociarEtiquetas(columnaContenido.find('#listing_bes'));
    if (activo.length) {
        pasos.scrollLeft(activo.position().left - pasos.position().left + pasos.scrollLeft());
    }
    return true;
};

/** Añade el encabezado y la navegación compartidos a las pantallas de publicación. */
const organizarPublicacionAlojamiento = () => {
    const formulario = $('#list_space');
    const pasos = $('.customlisting').first();
    const panel = formulario.length ? formulario.closest('.main-panel') : pasos.closest('.main-panel');
    const pagina = panel.closest('.margin-top-85');
    if (!panel.length || !pagina.length || (!formulario.length && !pasos.length)) {
        console.error('No se pudo preparar la publicación: faltan elementos originales de la página.');
        return;
    }
    if (pasos.length && !organizarPasos(pasos, panel)) return;

    pagina.addClass('reda-area-usuario-pagina');
    panel.addClass('reda-area-usuario reda-publicacion');
    if (formulario.length) organizarCreacion(formulario, panel);

    const texto = (clave) => (window.RedaAlojamientoJson || {})[clave] || clave;
    agregarEncabezadoArea(panel, texto(formulario.length ? 'Publicar alojamiento' : 'Tu alojamiento'),
        texto(formulario.length ? 'Cuéntanos sobre tu espacio para comenzar' : 'Completa la información de tu alojamiento'));
    agregarBarraMovilUsuario(pagina);
};

$(organizarPublicacionAlojamiento);
