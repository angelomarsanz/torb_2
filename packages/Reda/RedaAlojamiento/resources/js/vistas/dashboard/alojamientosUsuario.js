/**
 * Adapta el listado original de alojamientos al diseño del área de usuario,
 * conservando el filtro, los estados, los enlaces y la paginación existentes.
 */
import { agregarBarraMovilUsuario, agregarEncabezadoArea } from '../../general/navegacionUsuario.js';

/** Aplica el encabezado y las tarjetas reutilizando los elementos originales. */
const organizarAlojamientosUsuario = () => {
    const filtro = $('#listing-form');
    const listado = $('#products');
    const panel = filtro.closest('.main-panel');
    const pagina = panel.closest('.margin-top-85');
    const contenido = filtro.closest('.container-fluid');
    const barra = filtro.closest('.list-bacground');
    if (!filtro.length || !listado.length || !panel.length || !pagina.length || !contenido.length || !barra.length) {
        console.error('No se pudo preparar el diseño de alojamientos: faltan elementos del listado original.');
        return;
    }

    const texto = (clave) => (window.RedaAlojamientoJson || {})[clave] || clave;
    pagina.addClass('reda-area-usuario-pagina');
    panel.addClass('reda-area-usuario reda-alojamientos-usuario');
    barra.addClass('reda-alojamientos-usuario__filtro');
    listado.addClass('reda-alojamientos-usuario__lista');
    listado.children('div').children('.row.border').each(function () {
        const tarjeta = $(this).addClass('reda-area-usuario__tarjeta reda-alojamientos-usuario__tarjeta');
        tarjeta.children('div').eq(0).addClass('reda-alojamientos-usuario__imagen');
        tarjeta.children('div').eq(1).addClass('reda-alojamientos-usuario__datos');
        tarjeta.children('div').eq(2).addClass('reda-alojamientos-usuario__acciones');
    });

    agregarEncabezadoArea(contenido, texto('Mis alojamientos'), texto('Administra tus alojamientos y sus calendarios'));
    agregarBarraMovilUsuario(pagina);
    pagina.find('.reda-area-usuario__barra-movil a').filter(function () {
        return new URL(this.href, window.location.href).pathname.replace(/\/+$/, '') === window.location.pathname.replace(/\/+$/, '');
    }).attr('aria-current', 'page');
};

$(organizarAlojamientosUsuario);
