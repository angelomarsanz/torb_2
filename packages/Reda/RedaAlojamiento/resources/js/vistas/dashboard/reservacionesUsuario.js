/**
 * Adapta el listado original de reservaciones al área de usuario, conservando
 * filtros, estados, paginación y acciones originales, y añade acceso al chat del huésped.
 */
import { agregarBarraMovilUsuario, agregarEncabezadoArea } from '../../general/navegacionUsuario.js';
import { agregarEnlaceChatReserva } from '../../general/enlaceChatReserva.js';

/** Presenta las tarjetas de reservaciones y enlaza cada una con su conversación. */
const organizarReservacionesUsuario = () => {
    const filtro = $('#my-bookings-form');
    const panel = filtro.closest('.main-panel');
    const pagina = panel.closest('.margin-top-85');
    const contenido = filtro.closest('.container-fluid');
    const barra = filtro.closest('.list-bacground');
    if (!filtro.length || !panel.length || !pagina.length || !contenido.length || !barra.length) {
        console.error('No se pudo preparar el diseño de reservaciones: faltan elementos del listado original.');
        return;
    }

    const texto = (clave) => (window.RedaAlojamientoJson || {})[clave] || clave;
    pagina.addClass('reda-area-usuario-pagina');
    panel.addClass('reda-area-usuario reda-reservaciones-usuario');
    barra.addClass('reda-alojamientos-usuario__filtro');
    contenido.children('[data-reda-reserva-id][data-reda-propiedad-id]').each(function () {
        const tarjeta = $(this).addClass('reda-area-usuario__tarjeta reda-alojamientos-usuario__tarjeta reda-reservaciones-usuario__tarjeta');
        tarjeta.children('.col-md-3').addClass('reda-alojamientos-usuario__imagen');
        const datos = tarjeta.children('.col-md-9').addClass('reda-alojamientos-usuario__datos');
        datos.children('.row').first().addClass('reda-reservaciones-usuario__titulo');
        datos.children('.d-flex').first().addClass('reda-reservaciones-usuario__detalle');
        const nombreHuesped = datos.find('a[href*="/users/show/"]').last().text().trim();
        agregarEnlaceChatReserva(tarjeta, datos, nombreHuesped);
    });

    agregarEncabezadoArea(contenido, texto('Reservaciones'), texto('Administra las reservaciones de tus alojamientos'));
    agregarBarraMovilUsuario(pagina);
    pagina.find('.reda-area-usuario__barra-movil a[href$="/properties"]').attr('aria-current', 'page');
};

$(organizarReservacionesUsuario);
