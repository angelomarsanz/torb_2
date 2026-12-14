/**
 * Adapta Mis viajes al diseño del área de usuario sin sustituir el filtro,
 * los enlaces de reserva, los pagos ni las acciones agregadas por Reda.
 */
import { agregarBarraMovilUsuario, agregarEncabezadoArea } from '../../general/navegacionUsuario.js';

/** Presenta el encabezado y adapta las tarjetas originales de viajes. */
const organizarViajesUsuario = () => {
    const filtro = $('#my-trip-form');
    const panel = filtro.closest('.main-panel');
    const pagina = panel.closest('.margin-top-85');
    const contenido = filtro.closest('.container-fluid');
    const barra = filtro.closest('.list-bacground');
    if (!filtro.length || !panel.length || !pagina.length || !contenido.length || !barra.length) {
        console.error('No se pudo preparar el diseño de viajes: faltan elementos del listado original.');
        return;
    }

    const texto = (clave) => (window.RedaAlojamientoJson || {})[clave] || clave;
    pagina.addClass('reda-area-usuario-pagina');
    panel.addClass('reda-area-usuario reda-reservaciones-usuario');
    barra.addClass('reda-alojamientos-usuario__filtro');
    contenido.children('.row.border.p-2').each(function () {
        const tarjeta = $(this).addClass('reda-area-usuario__tarjeta reda-alojamientos-usuario__tarjeta reda-reservaciones-usuario__tarjeta');
        tarjeta.children('.col-md-3').addClass('reda-alojamientos-usuario__imagen');
        const datos = tarjeta.children('.col-md-9').addClass('reda-alojamientos-usuario__datos');
        datos.children('.row').first().addClass('reda-reservaciones-usuario__titulo');
        datos.children('.d-flex').first().addClass('reda-reservaciones-usuario__detalle');
    });

    agregarEncabezadoArea(contenido, texto('Mis viajes'), texto('Consulta tus viajes y administra tus reservas'));
    agregarBarraMovilUsuario(pagina);
    pagina.find('.reda-area-usuario__barra-movil a[href$="/properties"]').attr('aria-current', 'page');
};

$(organizarViajesUsuario);
