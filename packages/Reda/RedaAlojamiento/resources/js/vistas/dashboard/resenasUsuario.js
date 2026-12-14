/**
 * Adapta las reseñas recibidas y realizadas al área de usuario,
 * conservando pestañas, enlaces, paginación y el modal originales.
 */
import { agregarBarraMovilUsuario, agregarEncabezadoArea } from '../../general/navegacionUsuario.js';

/** Añade enlaces a las dos vistas reutilizando las rutas del menú original. */
const agregarNavegacionResenas = (columna) => {
    const texto = (clave) => (window.RedaAlojamientoJson || {})[clave] || clave;
    const destinos = [
        { ruta: '/users/reviews', etiqueta: 'Reseñas recibidas' },
        { ruta: '/users/reviews_by_you', etiqueta: 'Reseñas realizadas' }
    ];
    const enlaces = destinos.map((destino) => $(`.mobile-side a[href$="${destino.ruta}"], #collapseReviews a[href$="${destino.ruta}"]`).first().attr('href'));
    if (enlaces.some((enlace) => !enlace)) {
        console.error('No se pudo preparar la navegación de reseñas: faltan enlaces originales.');
        return;
    }

    const navegacion = $('<nav class="reda-area-usuario__navegacion navbar"></nav>').attr('aria-label', texto('Navegación de reseñas'));
    const lista = $('<ul></ul>');
    destinos.forEach((destino, indice) => {
        const enlace = $('<a></a>').attr('href', enlaces[indice]).text(texto(destino.etiqueta));
        if (window.location.pathname.replace(/\/+$/, '') === new URL(enlaces[indice], window.location.href).pathname.replace(/\/+$/, '')) {
            enlace.attr('aria-current', 'page');
        }
        lista.append($('<li></li>').append(enlace));
    });
    navegacion.append(lista);
    const encabezado = columna.children('.reda-area-usuario__encabezado');
    if (encabezado.length) encabezado.after(navegacion);
    else columna.prepend(navegacion);
};

/** Aplica clases a las reseñas y a sus controles sin sustituir sus elementos. */
const organizarResenasUsuario = () => {
    const columna = $('.margin-top-85 > .row > .col-lg-10').first();
    const pagina = columna.closest('.margin-top-85');
    const pestañas = columna.find('.nav[role="tablist"]').first();
    const barra = columna.find('.list-bacground').first();
    if (!columna.length || !pagina.length || !barra.length) {
        console.error('No se pudo preparar el diseño de reseñas: faltan elementos originales.');
        return;
    }

    const texto = (clave) => (window.RedaAlojamientoJson || {})[clave] || clave;
    const realizadas = pestañas.length > 0;
    pagina.addClass('reda-area-usuario-pagina');
    columna.addClass('reda-area-usuario reda-resenas-usuario');
    if (realizadas) pestañas.addClass('reda-resenas-usuario__pestanas');
    else barra.addClass('reda-alojamientos-usuario__filtro');
    columna.find('.row.border').filter(function () {
        return $(this).children('.col-md-3').length && $(this).children('.col-md-9').length;
    }).each(function () {
        const tarjeta = $(this).addClass('reda-area-usuario__tarjeta reda-resenas-usuario__tarjeta');
        tarjeta.children('.col-md-3').addClass('reda-resenas-usuario__imagen');
        tarjeta.children('.col-md-9').addClass('reda-resenas-usuario__datos');
    });
    columna.find('.row.jutify-content-center').addClass('reda-resenas-usuario__vacio');
    $('#myModal').addClass('reda-area-usuario reda-resenas-usuario__modal');
    agregarEncabezadoArea(columna, texto(realizadas ? 'Reseñas realizadas' : 'Reseñas recibidas'),
        texto(realizadas ? 'Consulta y escribe tus reseñas' : 'Consulta las reseñas que has recibido'));
    agregarNavegacionResenas(columna);
    agregarBarraMovilUsuario(pagina);
};

$(organizarResenasUsuario);
