/**
 * Adapta los alojamientos favoritos al área de usuario y conserva la
 * paginación y el cambio de favorito originales.
 */
import { agregarBarraMovilUsuario, agregarEncabezadoArea } from '../../general/navegacionUsuario.js';

/** Actualiza el estado accesible del control original de favoritos. */
const actualizarControlFavorito = (control) => {
    const texto = (clave) => (window.RedaAlojamientoJson || {})[clave] || clave;
    const activo = control.attr('data-status') === '1';
    const nombre = control.closest('.reda-favoritos-usuario__tarjeta').find('.reda-alojamientos-usuario__datos p.font-weight-700').first().text().trim();
    const accion = texto(activo ? 'Quitar de favoritos' : 'Añadir a favoritos');
    control.attr({
        'aria-pressed': String(activo),
        'aria-label': nombre ? `${accion}: ${nombre}` : accion
    });
};

/** Presenta las tarjetas existentes y habilita su control de favorito con teclado. */
const organizarFavoritosUsuario = () => {
    const contenido = $('.margin-top-85 > .row > .col-lg-10 > .main-panel > .container-fluid').first();
    const panel = contenido.closest('.main-panel');
    const pagina = panel.closest('.margin-top-85');
    const barra = contenido.children('.row').first().find('.list-bacground').first();
    if (!contenido.length || !panel.length || !pagina.length || !barra.length) {
        console.error('No se pudo preparar el diseño de favoritos: faltan elementos del listado original.');
        return;
    }

    const texto = (clave) => (window.RedaAlojamientoJson || {})[clave] || clave;
    pagina.addClass('reda-area-usuario-pagina');
    panel.addClass('reda-area-usuario reda-alojamientos-usuario reda-favoritos-usuario');
    barra.addClass('reda-alojamientos-usuario__filtro');
    contenido.children('.row.position-center').addClass('reda-favoritos-usuario__vacio');
    contenido.children('.row').filter(function () {
        return $(this).find('.book_mark_change').length > 0;
    }).each(function () {
        const tarjeta = $(this).addClass('reda-area-usuario__tarjeta reda-alojamientos-usuario__tarjeta reda-favoritos-usuario__tarjeta');
        tarjeta.children('.col-md-3').addClass('reda-alojamientos-usuario__imagen');
        tarjeta.children('.col-md-9').addClass('reda-alojamientos-usuario__datos');
    });

    contenido.find('.book_mark_change').each(function () {
        const control = $(this).attr({ role: 'button', tabindex: '0' });
        control.parent().addClass('reda-favoritos-usuario__accion');
        control.find('i').attr('aria-hidden', 'true');
        actualizarControlFavorito(control);
    });
    contenido.on('keydown', '.book_mark_change', function (evento) {
        if (evento.key === 'Enter' || evento.key === ' ') {
            evento.preventDefault();
            $(this).trigger('click');
        }
    });
    const observador = new MutationObserver((cambios) => {
        cambios.forEach((cambio) => {
            if ($(cambio.target).is('.book_mark_change')) actualizarControlFavorito($(cambio.target));
        });
    });
    observador.observe(contenido[0], { subtree: true, attributes: true, attributeFilter: ['data-status'] });

    agregarEncabezadoArea(contenido, texto('Mis favoritos'), texto('Consulta los alojamientos que has guardado'));
    agregarBarraMovilUsuario(pagina);
    pagina.find('.reda-area-usuario__barra-movil a[href$="/user/favourite"]').attr('aria-current', 'page');
};

$(organizarFavoritosUsuario);
