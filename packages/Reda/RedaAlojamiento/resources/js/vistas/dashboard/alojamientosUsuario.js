/**
 * Adapta el listado original de alojamientos al diseño del área de usuario,
 * conservando el filtro, los estados, los enlaces y la paginación existentes.
 * Añade un calendario de consulta rápida para cada alojamiento, coordinado con la espera.
 */
import { agregarBarraMovilUsuario, agregarEncabezadoArea } from '../../general/navegacionUsuario.js';

/** Consulta las fechas ocupadas de un alojamiento propio. */
const consultarDisponibilidad = (idAlojamiento) => new Promise((resolve) => {
    $.ajax({
        url: `${APP_URL}/reda/alojamientos/${encodeURIComponent(idAlojamiento)}/disponibilidad`,
        type: 'GET',
        dataType: 'json',
        success: (datos) => resolve(datos),
        error: (error) => resolve({
            success: false,
            mensaje_usuario: error.responseJSON?.mensaje_usuario || texto('Error al consultar las fechas ocupadas'),
        }),
    });
});

/** Obtiene un texto traducido del plugin. */
const texto = (clave) => (window.RedaAlojamientoJson || {})[clave] || clave;

/** Abre un calendario de solo lectura con las noches ocupadas y bloqueadas. */
const mostrarCalendario = (nombre, fechasOcupadas) => {
    const modal = $('#reda-calendario-alojamiento');
    modal.find('.modal-title').text(texto('Disponibilidad del alojamiento'));
    modal.find('.reda-calendario-alojamiento__nombre').text(nombre);
    const campo = modal.find('.reda-calendario-alojamiento__campo')[0];
    if (campo._flatpickr) campo._flatpickr.destroy();
    window.flatpickr(campo, {
        inline: true,
        minDate: 'today',
        locale: window.flatpickr.l10ns[document.documentElement.lang?.split('-')[0]] || window.flatpickr.l10ns.default,
        disable: fechasOcupadas,
        onChange: (_fechas, _fecha, instancia) => instancia.clear(false),
        onDayCreate: (_fechas, _fecha, _instancia, dia) => {
            dia.tabIndex = -1;
            if (dia.classList.contains('flatpickr-disabled')) {
                dia.setAttribute('aria-label', `${dia.getAttribute('aria-label')} — ${texto('No disponible')}`);
            }
        },
        onReady: (_fechas, _fecha, instancia) => {
            $(instancia.calendarContainer).find('.flatpickr-prev-month, .flatpickr-next-month').each(function () {
                const control = $(this);
                control.attr({
                    role: 'button',
                    tabindex: '0',
                    'aria-label': texto(control.hasClass('flatpickr-prev-month') ? 'Mes anterior' : 'Mes siguiente'),
                }).on('keydown', (evento) => {
                    if (evento.key === 'Enter' || evento.key === ' ') {
                        evento.preventDefault();
                        this.click();
                    }
                });
            });
        },
    });
    modal.modal('show');
};

/** Inserta los controles y consulta la disponibilidad al abrirlos. */
const agregarCalendarios = (listado) => {
    const ids = window.RedaIdsAlojamientos;
    const tarjetas = listado.children('div').children('.row.border');
    if (!Array.isArray(ids) || ids.length !== tarjetas.length) {
        console.error('No se pudieron asociar los alojamientos con sus calendarios.');
        return;
    }
    if (!tarjetas.length) return;

    $('body').append(`
        <div class="modal fade" id="reda-calendario-alojamiento" tabindex="-1" role="dialog" aria-labelledby="reda-calendario-titulo" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered" role="document">
                <div class="modal-content reda-calendario-alojamiento">
                    <div class="modal-header">
                        <h2 class="modal-title" id="reda-calendario-titulo"></h2>
                        <button type="button" class="close" data-dismiss="modal"><span aria-hidden="true">&times;</span></button>
                    </div>
                    <div class="modal-body">
                        <p class="reda-calendario-alojamiento__nombre"></p>
                        <div class="reda-calendario-alojamiento__leyenda"><span></span><span></span></div>
                        <input type="text" class="reda-calendario-alojamiento__campo" aria-hidden="true" tabindex="-1">
                    </div>
                </div>
            </div>
        </div>`);
    const modal = $('#reda-calendario-alojamiento');
    modal.find('.close').attr('aria-label', texto('Cerrar'));
    modal.find('.reda-calendario-alojamiento__leyenda span').eq(0).text(texto('Disponible'));
    modal.find('.reda-calendario-alojamiento__leyenda span').eq(1).text(texto('No disponible'));

    tarjetas.each(function (indice) {
        const tarjeta = $(this);
        const nombre = tarjeta.find('.reda-alojamientos-usuario__datos a p').first().text().trim();
        const boton = $('<button>', {
            type: 'button',
            class: 'reda-alojamientos-usuario__calendario',
            'aria-label': `${texto('Ver calendario de disponibilidad')}: ${nombre}`,
            title: texto('Ver calendario de disponibilidad'),
        });
        boton.append('<i class="far fa-calendar-alt" aria-hidden="true"></i> ').append($('<span>').text(texto('Ver calendario')));
        tarjeta.find('.reda-alojamientos-usuario__acciones .align-self-center').append(boton);
        boton.on('click', async () => {
            if (!window.RedaNotificaciones || typeof window.flatpickr !== 'function') {
                console.error('No están disponibles las notificaciones o el calendario.');
                alert(texto('No se pudo abrir el calendario. Inténtalo nuevamente.'));
                return;
            }
            boton.prop('disabled', true);
            window.RedaNotificaciones.esperar();
            const respuesta = await consultarDisponibilidad(ids[indice]);
            boton.prop('disabled', false);
            if (!respuesta.success || !Array.isArray(respuesta.respuesta)) {
                const mensaje = respuesta.mensaje_usuario || texto('Error al consultar las fechas ocupadas');
                window.RedaNotificaciones.notificar(texto('Error'), $('<div>').text(mensaje).html(), 'error');
                return;
            }
            const aviso = $('#modal-notificacion');
            aviso.one('hidden.bs.modal', () => mostrarCalendario(nombre, respuesta.respuesta));
            const estadoAviso = aviso.data('bs.modal');
            if (estadoAviso && estadoAviso._isTransitioning) {
                aviso.one('shown.bs.modal', () => aviso.modal('hide'));
            } else {
                aviso.modal('hide');
            }
        });
    });
};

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

    agregarCalendarios(listado);
    agregarEncabezadoArea(contenido, texto('Mis alojamientos'), texto('Administra tus alojamientos y sus calendarios'));
    agregarBarraMovilUsuario(pagina);
    pagina.find('.reda-area-usuario__barra-movil a').filter(function () {
        return new URL(this.href, window.location.href).pathname.replace(/\/+$/, '') === window.location.pathname.replace(/\/+$/, '');
    }).attr('aria-current', 'page');
};

$(organizarAlojamientosUsuario);
