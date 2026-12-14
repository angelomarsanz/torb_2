/**
 * Adapta las páginas de material QR y calificaciones de negocios al área de usuario,
 * conservando las búsquedas, descargas, enlaces y paginación existentes.
 */
import { agregarBarraMovilUsuario, agregarEncabezadoArea } from '../../general/navegacionUsuario.js';

/** Añade navegación entre las páginas reutilizando los enlaces del menú del usuario. */
const agregarNavegacionCalificaciones = (contenido) => {
    const texto = (clave) => (window.RedaAlojamientoJson || {})[clave] || clave;
    const destinos = [
        { ruta: '/reda/negocios/mis-calificaciones/qr', etiqueta: 'Material de calificación' },
        { ruta: '/reda/negocios/mis-calificaciones/listado', etiqueta: 'Calificaciones de negocios' }
    ];
    const enlaces = destinos.map((destino) => $(`.mobile-side a[href$="${destino.ruta}"], #collapseReviews a[href$="${destino.ruta}"]`).first().attr('href'));
    if (enlaces.some((enlace) => !enlace)) {
        console.error('No se pudo preparar la navegación de calificaciones: faltan enlaces originales.');
        return;
    }

    const navegacion = $('<nav class="reda-area-usuario__navegacion navbar"></nav>')
        .attr('aria-label', texto('Navegación de calificaciones de negocios'));
    const lista = $('<ul></ul>');
    destinos.forEach((destino, indice) => {
        const enlace = $('<a></a>').attr('href', enlaces[indice]).text(texto(destino.etiqueta));
        if (window.location.pathname.replace(/\/+$/, '') === new URL(enlaces[indice], window.location.href).pathname.replace(/\/+$/, '')) {
            enlace.attr('aria-current', 'page');
        }
        lista.append($('<li></li>').append(enlace));
    });
    contenido.children('.reda-area-usuario__encabezado').after(navegacion.append(lista));
};

/** Identifica el panel principal, evitando el del menú lateral, y conserva sus controles. */
const organizarCalificacionesNegocio = () => {
    const marcador = $('#calificacion_experiencia, #listado_calificaciones_duenio').first();
    const pagina = marcador.next('.margin-top-85');
    const panel = pagina.children('.row').children('.col-lg-10').children('.main-panel').first();
    const contenido = panel.children('.container-fluid').first();
    const barra = contenido.find('.list-bacground').first();
    const titulo = barra.find('h1').first();
    const subtitulo = barra.find('p').first();
    if (!marcador.length || !pagina.length || !panel.length || !contenido.length || !barra.length || !titulo.length || !subtitulo.length) {
        console.error('No se pudo preparar el diseño de calificaciones: faltan elementos originales.');
        return;
    }

    pagina.addClass('reda-area-usuario-pagina');
    panel.addClass('reda-area-usuario reda-calificaciones-negocio');
    barra.addClass('reda-area-usuario__tarjeta reda-calificaciones-negocio__barra');
    contenido.find('.qr-card-container, .card-negocio').addClass('reda-area-usuario__tarjeta');
    contenido.find('.table-responsive').addClass('reda-area-usuario__tarjeta reda-calificaciones-negocio__tabla');
    contenido.find('.btn-generar-qr, .btn-descargar-cartel').addClass('reda-area-usuario__boton');
    $('#modalBusquedaInteligente, #modalGenerandoQR').addClass('reda-area-usuario reda-calificaciones-negocio__modal');

    const buscador = $('#trigger-busqueda-inteligente');
    const etiquetaBusqueda = (window.RedaAlojamientoJson || {})['Buscar negocios'] || 'Buscar negocios';
    const busquedaActual = buscador.find('input').val();
    buscador.attr({ role: 'button', tabindex: '0', 'aria-label': busquedaActual ? `${etiquetaBusqueda}: ${busquedaActual}` : etiquetaBusqueda });
    buscador.on('keydown', function (evento) {
        if (evento.target === this && (evento.key === 'Enter' || evento.key === ' ')) {
            evento.preventDefault();
            $(this).trigger('click');
        }
    });

    agregarEncabezadoArea(contenido, titulo.text().trim(), subtitulo.text().trim());
    if (contenido.children('.reda-area-usuario__encabezado').length) {
        titulo.parent().addClass('reda-calificaciones-negocio__resumen-repetido');
    }
    agregarNavegacionCalificaciones(contenido);
    agregarBarraMovilUsuario(pagina);
};

$(organizarCalificacionesNegocio);
