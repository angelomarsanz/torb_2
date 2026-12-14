/**
 * Adapta visualmente los pasos existentes de un negocio al área de usuario,
 * sin sustituir sus formularios, acciones ni componentes de Reda.
 */
import { agregarBarraMovilUsuario, agregarEncabezadoArea } from '../../general/navegacionUsuario.js';

/** Asocia las etiquetas del paso de descripción con sus campos originales. */
const asociarEtiquetasDescripcion = (contenido) => {
    contenido.find('#list_des [name="titulo"], #list_des [name="descripcion"], #list_des [name="categoria_negocio"]').each(function () {
        const campo = $(this);
        const etiqueta = campo.parent().children('label').first();
        if (!etiqueta.length) return;

        const identificador = campo.attr('id') || `reda-negocio-${campo.attr('name')}`;
        campo.attr('id', identificador);
        etiqueta.attr('for', identificador);
    });
};

/** Presenta el encabezado, menú y tarjetas compartidas en los pasos del negocio. */
export const organizarInterfazPasosNegocio = () => {
    const menu = $('.stepper-menu-container').first();
    const pasos = menu.children('.customlisting');
    const columnaPasos = menu.parent();
    const columnaContenido = columnaPasos.next();
    const fila = columnaPasos.parent();
    const panel = fila.closest('.main-panel');
    const pagina = panel.closest('.margin-top-85');
    if (!pasos.length || !columnaContenido.length || !panel.length || !pagina.length || !fila.is(panel.children('.row'))) {
        console.error('No se pudo preparar el diseño del negocio: faltan elementos originales de los pasos.');
        return;
    }

    const texto = (clave) => (window.RedaAlojamientoJson || {})[clave] || clave;
    pagina.addClass('reda-area-usuario-pagina');
    panel.addClass('reda-area-usuario reda-publicacion reda-negocio-pasos');
    fila.addClass('reda-publicacion__distribucion');
    columnaPasos.addClass('reda-publicacion__columna-pasos');
    columnaContenido.addClass('reda-publicacion__contenido');
    pasos.addClass('reda-publicacion__pasos').attr({ 'aria-label': texto('Pasos del negocio'), tabindex: '0' });
    const activo = pasos.find('li.is-active').first();
    activo.children('a').attr('aria-current', 'step');
    menu.after($('<p class="reda-publicacion__ayuda-pasos"></p>').text(texto('Desliza para ver las demás opciones')));
    columnaContenido.find('form > .border, form > .row > .border').addClass('reda-publicacion__seccion');
    if ($('.formulario-de-pasos-experiencias').data('step') === 'descripcion') {
        asociarEtiquetasDescripcion(columnaContenido);
    }
    agregarEncabezadoArea(panel, texto('Tu negocio'), texto('Completa la información de tu negocio'));
    agregarBarraMovilUsuario(pagina);
    if (activo.length && window.matchMedia('(max-width: 991.98px)').matches) {
        const desplazamiento = activo.offset().left - pasos.offset().left + pasos.scrollLeft();
        pasos.scrollLeft(desplazamiento - (pasos.innerWidth() - activo.outerWidth()) / 2);
    }
};
