/**
 * Adapta el dashboard a tarjetas responsivas y añade accesos a alojamientos y tutoriales.
 */
import { agregarBarraMovilUsuario } from '../../general/navegacionUsuario.js';

/** Devuelve el texto traducido o su versión original en español. */
const textoPanel = (clave) => (window.RedaAlojamientoJson || {})[clave] || clave;

/** Añade el saludo utilizando el avatar y la ruta de fotografías existentes. */
const agregarEncabezadoPanel = (contenedor) => {
    const imagen = $('.header_area .head_avatar').first();
    const enlacePerfil = $('.mobile-side a[href$="/users/profile"]').first();
    if (!imagen.length || !enlacePerfil.length) {
        console.error('No se pudo preparar el saludo del panel: faltan el avatar o el enlace del perfil.');
        return;
    }
    const encabezado = $('<section class="reda-area-usuario__encabezado reda-panel-usuario__encabezado"></section>');
    const avatar = $('<div class="reda-area-usuario__avatar"></div>');
    const rutaFotos = `${enlacePerfil.attr('href').replace(/\/+$/, '')}/media`;
    const fotos = $('<a class="reda-area-usuario__cambiar-foto"></a>')
        .attr({ href: rutaFotos, 'aria-label': textoPanel('Cambiar fotografía') })
        .append('<i class="fas fa-camera" aria-hidden="true"></i>');
    avatar.append(imagen.clone().removeClass('head_avatar'), fotos);
    const saludo = textoPanel('¡Hola, :nombre!').replace(':nombre', imagen.attr('alt') || '');
    const presentacion = $('<div class="reda-area-usuario__presentacion"></div>').append(
        $('<h1></h1>').text(saludo),
        $('<p></p>').text(textoPanel('Aquí tienes un resumen de tu actividad'))
    );
    encabezado.append(avatar, presentacion);
    contenedor.prepend(encabezado);
};

/** Organiza las tarjetas y mantiene los contadores y accesos originales. */
const organizarResumenPanel = (fila) => {
    fila.addClass('reda-panel-usuario__resumen');
    fila.children('div').each(function () {
        const columna = $(this);
        const cuerpo = columna.find('.card-body').first();
        const titulo = cuerpo.children('p').first();
        const icono = titulo.find('i').first();
        if (!cuerpo.length || !titulo.length || !icono.length) return;
        columna.addClass('reda-panel-usuario__resumen-columna');
        cuerpo.addClass('reda-panel-usuario__resumen-contenido');
        titulo.addClass('reda-panel-usuario__resumen-titulo');
        icono.detach().removeClass('mr-2 text-16 align-middle badge-dark rounded-circle p-3 vbadge-success')
            .addClass('reda-panel-usuario__resumen-icono').prependTo(cuerpo);
        if (columna.is('#card-negocios-dashboard')) {
            columna.addClass('reda-panel-usuario__negocios');
        } else {
            if (!cuerpo.children('a').length) {
                const destinoPagos = $('.mobile-side a[href$="/users/payout-list"]').first().attr('href');
                const saldo = cuerpo.children('p').not(titulo).first();
                if (destinoPagos && saldo.length) {
                    saldo.wrap($('<a></a>').attr({ href: destinoPagos, 'aria-label': textoPanel('Ver pagos') }));
                }
            }
            cuerpo.children('a').addClass('reda-panel-usuario__resumen-enlace')
                .append('<i class="fas fa-arrow-right" aria-hidden="true"></i>');
        }
    });
};

/** Aplica tarjetas a los listados y añade accesos a sus páginas existentes. */
const organizarActividadPanel = (filaResumen) => {
    const filaActividad = filaResumen.next('.row');
    const reservas = filaActividad.children('div').first();
    const transacciones = filaActividad.children('div').eq(1);
    if (!reservas.length || !transacciones.length) {
        console.error('No se pudo preparar la actividad del panel: faltan sus secciones originales.');
        return;
    }
    filaActividad.addClass('reda-panel-usuario__actividad');
    [
        { columna: reservas, selector: '.mobile-side a[href$="/my-bookings"]', etiqueta: 'Ver todas las reservas' },
        { columna: transacciones, selector: '.mobile-side a[href$="/users/transaction-history"]', etiqueta: 'Ver todas las transacciones' }
    ].forEach(({ columna, selector, etiqueta }) => {
        columna.addClass('reda-panel-usuario__actividad-columna');
        const cabecera = columna.find('.card-header').first();
        const destino = $(selector).first().attr('href');
        if (!cabecera.length || !destino) {
            console.error('No se pudo añadir el acceso a la actividad del panel:', etiqueta);
            return;
        }
        cabecera.append($('<a class="reda-panel-usuario__ver-todas"></a>')
            .attr({ href: destino, 'aria-label': textoPanel(etiqueta) })
            .text(textoPanel('Ver todas'))
            .append(' <i class="fas fa-arrow-right" aria-hidden="true"></i>'));
    });
    if (!reservas.find('.widget li').length) {
        reservas.find('.card-body').first().prepend('<i class="far fa-calendar-alt reda-panel-usuario__estado-vacio" aria-hidden="true"></i>');
    }
    if (!transacciones.find('#transaction-table-body1 tr').length) {
        transacciones.find('.card-body').first().prepend('<i class="far fa-file-alt reda-panel-usuario__estado-vacio" aria-hidden="true"></i>');
    }
};

/** Presenta los accesos de publicación y de ayuda junto al resumen. */
const agregarAccesosPanel = (filaResumen) => {
    const enlaceOriginal = $('#left_modal a[href$="/property/create"]').first();
    const accesos = $('<div class="reda-panel-usuario__accesos"></div>');
    if (enlaceOriginal.length) {
        const acceso = $('<section class="reda-panel-usuario__acceso"></section>');
        const textos = $('<div></div>').append(
            $('<h2></h2>').text(textoPanel('Gestiona tus alojamientos')),
            $('<p></p>').text(textoPanel('Publica tu espacio y recibe huéspedes'))
        );
        const enlace = $('<a class="btn vbtn-outline-success reda-area-usuario__boton"></a>')
            .attr('href', enlaceOriginal.attr('href'))
            .text(textoPanel('Publicar alojamiento'));
        textos.append(enlace);
        acceso.append(textos, '<i class="fas fa-home reda-panel-usuario__acceso-icono" aria-hidden="true"></i>');
        accesos.append(acceso);
    } else {
        console.error('No se pudo añadir el acceso de publicación: falta el enlace original.');
    }

    const tituloTutorial = textoPanel('Aprende a usar :nombre')
        .replace(':nombre', () => window.RedaNombreSitio || 'Rumi');
    const tutorial = $('<section class="reda-panel-usuario__acceso"></section>');
    const textosTutorial = $('<div></div>').append(
        $('<h2></h2>').text(tituloTutorial),
        $('<p></p>').text(textoPanel('Consulta guías y tutoriales')),
        $('<a class="btn vbtn-outline-success reda-area-usuario__boton"></a>')
            .attr('href', 'https://ayuda.rumi.com.ve')
            .text(textoPanel('Ver tutorial'))
    );
    tutorial.append(textosTutorial, '<i class="fas fa-book reda-panel-usuario__acceso-icono" aria-hidden="true"></i>');
    accesos.append(tutorial);
    filaResumen.after(accesos);
};

$(function () {
    const contenedor = $('.margin-top-85 > .row > .col-lg-10 > .container-fluid').first();
    const filaResumen = contenedor.children('.row.mt-4').first();
    if (!contenedor.length || !filaResumen.length) {
        console.error('No se pudo preparar el dashboard: falta su contenido original.');
        return;
    }
    const pagina = contenedor.closest('.margin-top-85');
    pagina.addClass('reda-area-usuario-pagina reda-panel-usuario');
    contenedor.addClass('reda-panel-usuario__contenido');
    agregarEncabezadoPanel(contenedor);
    organizarResumenPanel(filaResumen);
    organizarActividadPanel(filaResumen);
    agregarAccesosPanel(filaResumen);
    agregarBarraMovilUsuario(pagina, true);
});
