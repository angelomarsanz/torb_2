/**
 * Resumen: Gestión de menús adicionales en la barra lateral del panel administrativo (Backend).
 * Este archivo inyecta de forma reactiva y no invasiva las opciones de "Negocios" (incluida la
 * subopción "Atención al comercio") y "Mediaciones" (como submenú desplegable con "Listado" y
 * condicionalmente "Configuración" exclusivo para Rol 1) en el menú lateral AdminLTE original.
 * Permite que los usuarios con rol 1 (Admin) y rol 2 (Atención al usuario) tengan acceso a "Mediaciones",
 * garantizando que "Configuración" solo esté visible y disponible para administradores con Rol 1.
 * Ofrece "Mensajes y Alertas" a ambos roles, incluso si el permiso nativo oculta el enlace "Messages"
 * para el rol 2, e inserta el submenú en un anclaje alternativo en ese caso.
 * Convierte las plantillas de correo en un submenú de correos y textos con ícono SVG propio.
 * Actualiza dinámicamente los contadores del menú.
 * Incluye los accesos a reinicios de pruebas cuando el servidor los habilita para el rol 1
 * y desplaza la barra lateral si la subopción queda fuera del área visible.
 */
import { mediacionSvg } from '../../../general/iconos';
import iconoPlantillas from '../../../general/iconos/plantillas.svg';
import { obtenerConteoMediaciones } from '../../../general/menus/obtenerConteoMediaciones.js';

/**
 * Función principal que orquesta la inyección y el comportamiento de los menús del plugin en el panel admin.
 * Mantiene "Alertas" junto a su icono y conserva su contador a la derecha cuando es visible.
 * Incluye "Atención al comercio", el submenú de plantillas con ícono propio y el acceso a pruebas.
 */
export const menuLateralAdmin = () =>
{
    (function( $ ) {
        "use strict";
        const containerId = '.sidebar-menu';

        if ($(containerId).length) {
            console.log('Script para "Menú Lateral Admin" cargado correctamente.');

            $(function() {
                const baseUrl = window.location.origin;

                const $plantillasOriginal = $('.sidebar-menu a[href*="admin/email-template/1"]').closest('li');
                if ($plantillasOriginal.length && !$('#menu-plantillas').length) {
                    const traducciones = window.RedaAlojamientoJson || {};
                    const enlaceCorreos = $plantillasOriginal.find('a').attr('href');
                    const enlaceTextos = enlaceCorreos.replace(/admin\/email-template\/1(?:\/)?$/, 'admin/reda/plantillas/textos');
                    const esCorreos = window.location.pathname.includes('/admin/email-template/');
                    const esTextos = window.location.pathname.includes('/admin/reda/plantillas/textos');
                    const abierto = esCorreos || esTextos;
                    const rutaIcono = `${APP_URL.replace(/\/$/, '')}/public/${iconoPlantillas.replace(/^\/?(?:public\/)?/, '')}`;
                    const $icono = $('<span class="nav-icon reda-icono-plantillas" aria-hidden="true"></span>')
                        .css({ 'mask-image': `url("${rutaIcono}")`, '-webkit-mask-image': `url("${rutaIcono}")` });
                    const $menu = $('<li class="nav-item treeview" id="menu-plantillas"></li>');
                    const $titulo = $('<a href="#" class="nav-link" aria-controls="submenu-plantillas"></a>')
                        .attr('aria-expanded', abierto ? 'true' : 'false')
                        .append($icono)
                        .append($('<p></p>').text(traducciones['Plantillas'] || 'Plantillas')
                            .append('<i class="fa nav-arrow pull-right"></i>'));
                    const $lista = $('<ul id="submenu-plantillas" class="nav nav-treeview treeview-menu"></ul>');
                    [
                        { enlace: enlaceCorreos, texto: traducciones['Correos'] || 'Correos', activo: esCorreos },
                        { enlace: enlaceTextos, texto: traducciones['Textos'] || 'Textos', activo: esTextos }
                    ].forEach((opcion) => {
                        const $enlace = $('<a class="nav-link"></a>').attr('href', opcion.enlace)
                            .toggleClass('active', opcion.activo)
                            .append('<i class="nav-icon far fa-circle"></i>')
                            .append($('<p></p>').text(opcion.texto));
                        $lista.append($('<li class="nav-item"></li>').append($enlace));
                    });
                    $menu.toggleClass('active menu-open', abierto);
                    $titulo.toggleClass('active', abierto).find('.nav-arrow')
                        .addClass(abierto ? 'fa-angle-down' : 'fa-angle-left');
                    $lista.toggleClass('reda-admin-menu-hidden', !abierto).toggle(abierto);
                    $menu.append($titulo, $lista);
                    $plantillasOriginal.replaceWith($menu);
                    $titulo.on('click', function (evento) {
                        evento.preventDefault();
                        evento.stopImmediatePropagation();
                        const abrir = !$menu.hasClass('menu-open');
                        $menu.toggleClass('active menu-open', abrir);
                        $titulo.attr('aria-expanded', abrir ? 'true' : 'false');
                        $titulo.find('.nav-arrow').toggleClass('fa-angle-down', abrir).toggleClass('fa-angle-left', !abrir);
                        $lista.stop(true, true).slideToggle('fast');
                    });
                }

                if (window.RedaAdminUser && window.RedaAdminUser.reinicioMediacionesHabilitado && !$('#menu-pruebas-aplicacion').length) {
                    const traducciones = window.RedaAlojamientoJson || {};
                    const $menuPruebas = $(`
                        <li class="nav-item treeview" id="menu-pruebas-aplicacion">
                            <a href="#" class="nav-link pruebas-toggle" aria-expanded="false" aria-controls="submenu-pruebas-aplicacion"><i class="nav-icon fa fa-flask"></i>
                                <p>${traducciones["Pruebas aplicación"] || "Pruebas aplicación"}<i class="fa fa-angle-left nav-arrow pull-right"></i></p></a>
                            <ul id="submenu-pruebas-aplicacion" class="nav nav-treeview treeview-menu reda-admin-menu-hidden">
                                <li class="nav-item"><a class="nav-link btn-menu-reinicio" href="${window.RedaAdminUser.rutaReinicioMediaciones}">
                                    <i class="nav-icon far fa-circle"></i><p>${traducciones["Reiniciar mediaciones"] || "Reiniciar mediaciones"}</p></a></li>
                                <li class="nav-item"><a class="nav-link btn-menu-reinicio" href="${window.RedaAdminUser.rutaReinicioReservaciones}">
                                    <i class="nav-icon far fa-circle"></i><p>${traducciones["Reiniciar reservaciones y mediaciones"] || "Reiniciar reservaciones y mediaciones"}</p></a></li>
                            </ul>
                        </li>`);
                    $(containerId).append($menuPruebas);
                    $menuPruebas.find('.pruebas-toggle').on('click', function (evento) {
                        evento.preventDefault();
                        evento.stopImmediatePropagation();

                        const $enlace = $(this);
                        const $subMenu = $menuPruebas.find('.treeview-menu');
                        $subMenu.stop(true, true);
                        const abrir = !$menuPruebas.hasClass('menu-open');
                        $enlace.attr('aria-expanded', abrir ? 'true' : 'false');
                        $enlace.find('.pull-right').toggleClass('fa-angle-left', !abrir).toggleClass('fa-angle-down', abrir);

                        if (abrir) {
                            $subMenu.slideDown('fast', function () {
                                const barra = $menuPruebas.closest('.sidebar-wrapper')[0];
                                const opcion = $menuPruebas.find('.btn-menu-reinicio').last()[0];
                                if (barra && opcion) {
                                    const diferencia = opcion.getBoundingClientRect().bottom - barra.getBoundingClientRect().bottom;
                                    if (diferencia > 0) barra.scrollTop += diferencia;
                                }
                            });
                        } else {
                            $subMenu.slideUp('fast');
                        }
                        $menuPruebas.toggleClass('active menu-open', abrir);
                    });
                    $menuPruebas.find('.btn-menu-reinicio').on('click', function () {
                        if (window.RedaNotificaciones) window.RedaNotificaciones.esperar();
                    });
                }

                // 1. Inyección de Menú "Negocios" (Después de Properties)
                const $propertiesMenuItem = $('.sidebar-menu a[href*="admin/properties"]').closest('li');

                if ($propertiesMenuItem.length && !$('#menu-negocios').length) {
                    const linkOpcionesNegocios = `${baseUrl}/admin/reda/negocios/opciones-tipos-de-negocios`;
                    const linkConfiguracionPlanes = `${baseUrl}/admin/reda/negocios/configuracion-planes`;
                    const linkAtencionComercio = `${baseUrl}/admin/reda/general/soporte-tecnico`;
                    const labelNegocios = window.RedaAlojamientoJson["Negocios"] || "Negocios";
                    const labelConfigurarPlanes = window.RedaAlojamientoJson["Configurar planes"] || "Configurar planes";
                    const labelTiposNegocios = window.RedaAlojamientoJson["Tipos de negocios"] || "Tipos de negocios";
                    const labelAtencionComercio = window.RedaAlojamientoJson["Atención al comercio"] || "Atención al comercio";

                    const nuevoMenuHtml = `
                        <li class="nav-item treeview" id="menu-negocios">
                            <a href="#" class="nav-link negocios-toggle">
                                <i class="nav-icon fa fa-briefcase"></i>
                                <p>${labelNegocios}<i class="fa fa-angle-left nav-arrow pull-right"></i></p>
                            </a>
                            <ul class="nav nav-treeview treeview-menu reda-admin-menu-hidden">
                                <li class="nav-item">
                                    <a href="${linkConfiguracionPlanes}" class="nav-link btn-menu-negocios">
                                        <i class="nav-icon far fa-circle"></i><p>${labelConfigurarPlanes}</p>
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a href="${linkOpcionesNegocios}" class="nav-link btn-menu-negocios">
                                        <i class="nav-icon far fa-circle"></i><p>${labelTiposNegocios}</p>
                                    </a>
                                </li>
                                <li class="nav-item" id="menu-atencion-comercio">
                                    <a href="${linkAtencionComercio}" class="nav-link btn-menu-negocios">
                                        <i class="nav-icon far fa-circle"></i><p>${labelAtencionComercio}</p>
                                    </a>
                                </li>
                            </ul>
                        </li>
                    `;
                    $propertiesMenuItem.after(nuevoMenuHtml);
                    console.log('Opción "Negocios" inyectada.');

                    // Animación de espera al hacer clic en submenú de Negocios
                    $(document).on('click', '.btn-menu-negocios', function(e) {
                        if (this.href && !this.target && !e.ctrlKey && !e.metaKey) {
                            if (window.RedaNotificaciones && typeof window.RedaNotificaciones.esperar === 'function') {
                                window.RedaNotificaciones.esperar();
                            }
                        }
                    });

                    $('#menu-negocios > .negocios-toggle').on('click', function(e) {
                        e.preventDefault();
                        e.stopImmediatePropagation(); 

                        const $liPadre = $(this).closest('#menu-negocios');
                        const $subMenu = $liPadre.find('.treeview-menu');
                        const $flecha = $(this).find('.pull-right');

                        if ($subMenu.is(':visible')) {
                            $subMenu.slideUp('fast');
                            $liPadre.removeClass('active menu-open');
                            $flecha.removeClass('fa-angle-down').addClass('fa-angle-left');
                        } else {
                            $subMenu.slideDown('fast');
                            $liPadre.addClass('active menu-open');
                            $flecha.removeClass('fa-angle-left').addClass('fa-angle-down');
                        }
                    });
                }

                // 2. Inyección de Submenú "Mediaciones"
                // Disponible para usuarios con Rol 1 (Admin) y Rol 2 (Atención al usuario)
                if (!$('#menu-mediaciones').length) {
                    // Validar si window.RedaAdminUser indica permiso explícito de mediaciones
                    const tienePermisoMediaciones = window.RedaAdminUser ? window.RedaAdminUser.tieneAccesoMediaciones : true;

                    if (tienePermisoMediaciones) {
                        const esAdminRol1 = Boolean(
                            window.RedaAdminUser && (
                                window.RedaAdminUser.roleId === 1 || 
                                window.RedaAdminUser.esAdminTotal === true || 
                                (window.RedaAdminUser.roleName && window.RedaAdminUser.roleName.toLowerCase() === 'admin')
                            )
                        );

                        const linkMediaciones = `${baseUrl}/admin/reda/disputas`;
                        const linkConfiguracion = `${baseUrl}/admin/reda/disputas/configuracion`;
                        const labelMediaciones = window.RedaAlojamientoJson["Mediaciones"] || "Mediaciones";
                        const labelListado = window.RedaAlojamientoJson["Listado"] || "Listado";
                        const labelConfiguracion = window.RedaAlojamientoJson["Configuración"] || "Configuración";

                        const esRutaConfigActiva = window.location.href.includes('admin/reda/disputas/configuracion');
                        const esRutaListadoActiva = window.location.href.includes('admin/reda/disputas') && !esRutaConfigActiva;
                        const esRutaSubmenuActiva = window.location.href.includes('admin/reda/disputas');

                        let ultimoConteoMediaciones = null;

                        // La opción "Configuración" solo es visible y disponible para usuarios admin con Rol 1
                        const configuracionHtml = esAdminRol1 ? `
                            <li class="nav-item">
                                <a href="${linkConfiguracion}" class="nav-link btn-menu-mediacion-config ${esRutaConfigActiva ? 'active' : ''}">
                                <i class="far fa-circle nav-icon" style="font-size: 0.65rem;"></i>
                                <p>${labelConfiguracion}</p>
                                </a>
                            </li>
                        ` : '';

                        const mediacionMenuHtml = `
                            <li class="nav-item treeview ${esRutaSubmenuActiva ? 'active menu-open' : ''}" id="menu-mediaciones">
                                <a href="#" class="nav-link mediaciones-toggle ${esRutaSubmenuActiva ? 'active' : ''}">
                                    <span class="nav-icon reda-icon-svg-18">${mediacionSvg}</span>
                                    <p class="reda-mediaciones-texto-admin">${labelMediaciones}</p>
                                    <i class="fa ${esRutaSubmenuActiva ? 'fa-angle-down' : 'fa-angle-left'} nav-arrow pull-right"></i>
                                </a>
                                <ul class="nav nav-treeview treeview-menu ${esRutaSubmenuActiva ? '' : 'reda-admin-menu-hidden'}" style="${esRutaSubmenuActiva ? 'display: block;' : ''}">
                                    <li class="nav-item">
                                        <a href="${linkMediaciones}" class="nav-link btn-menu-mediacion-item ${esRutaListadoActiva ? 'active' : ''}">
                                            <i class="far fa-circle nav-icon" style="font-size: 0.65rem;"></i>
                                            <p class="reda-mediaciones-listado-texto-admin">${labelListado}</p>
                                        </a>
                                    </li>
                                    ${configuracionHtml}
                                </ul>
                            </li>
                        `;

                        // Puntos de anclaje jerárquicos: Bookings -> Menú Negocios -> Properties -> Customers -> Dashboard -> Final
                        const $bookingsMenuItem = $('.sidebar-menu a[href*="admin/bookings"]').closest('li');
                        const $negociosMenuItem = $('#menu-negocios');
                        const $propertiesMenuItem = $('.sidebar-menu a[href*="admin/properties"]').closest('li');
                        const $customersMenuItem = $('.sidebar-menu a[href*="admin/customers"]').closest('li');
                        const $dashboardMenuItem = $('.sidebar-menu a[href*="admin/dashboard"]').closest('li');

                        if ($bookingsMenuItem.length) {
                            $bookingsMenuItem.after(mediacionMenuHtml);
                        } else if ($negociosMenuItem.length) {
                            $negociosMenuItem.after(mediacionMenuHtml);
                        } else if ($propertiesMenuItem.length) {
                            $propertiesMenuItem.after(mediacionMenuHtml);
                        } else if ($customersMenuItem.length) {
                            $customersMenuItem.after(mediacionMenuHtml);
                        } else if ($dashboardMenuItem.length) {
                            $dashboardMenuItem.after(mediacionMenuHtml);
                        } else {
                            $('.sidebar-menu').append(mediacionMenuHtml);
                        }

                        console.log('Submenú "Mediaciones" inyectado para rol con acceso.');

                        // Función para actualizar los contadores en el encabezado de Mediaciones y en la opción Listado
                        const aplicarTextoContador = (conteo) => {
                            ultimoConteoMediaciones = conteo;
                            $('.reda-mediaciones-texto-admin').text(`${labelMediaciones} (${conteo})`);
                            $('.reda-mediaciones-listado-texto-admin').text(`${labelListado} (${conteo})`);
                        };

                        // Toggle para desplegar y replegar el submenú de Mediaciones
                        $('#menu-mediaciones > .mediaciones-toggle').on('click', function(e) {
                            e.preventDefault();
                            e.stopImmediatePropagation(); 

                            const $liPadre = $(this).closest('#menu-mediaciones');
                            const $subMenu = $liPadre.find('.treeview-menu, .nav-treeview');
                            const $flecha = $(this).find('.pull-right');

                            if ($subMenu.is(':visible')) {
                                $subMenu.slideUp('fast');
                                $liPadre.removeClass('active menu-open');
                                $flecha.removeClass('fa-angle-down').addClass('fa-angle-left');
                            } else {
                                $subMenu.slideDown('fast');
                                $liPadre.addClass('active menu-open');
                                $flecha.removeClass('fa-angle-left').addClass('fa-angle-down');

                                // Al hacer clic o tocar "Mediaciones", asegurarse de que en "Listado" aparezca el contador
                                if (ultimoConteoMediaciones !== null) {
                                    $('.reda-mediaciones-listado-texto-admin').text(`${labelListado} (${ultimoConteoMediaciones})`);
                                } else {
                                    actualizarContadorAdmin();
                                }
                            }
                        });

                        // Animación de espera al hacer clic en Listado de Mediaciones
                        $(document).on('click', '.btn-menu-mediacion-item', function(e) {
                            if (this.href && !this.target && !e.ctrlKey && !e.metaKey) {
                                if (window.location.pathname === '/admin/reda/disputas' || (window.location.href.includes('admin/reda/disputas') && !window.location.href.includes('configuracion'))) {
                                    e.preventDefault();
                                    return;
                                }
                                if (window.RedaNotificaciones && typeof window.RedaNotificaciones.esperar === 'function') {
                                    window.RedaNotificaciones.esperar();
                                }
                            }
                        });

                        // Animación de espera al hacer clic en Configuración de Mediaciones
                        $(document).on('click', '.btn-menu-mediacion-config', function(e) {
                            if (this.href && !this.target && !e.ctrlKey && !e.metaKey && this.href !== '#') {
                                if (window.location.href.includes('admin/reda/disputas/configuracion')) {
                                    e.preventDefault();
                                    return;
                                }
                                if (window.RedaNotificaciones && typeof window.RedaNotificaciones.esperar === 'function') {
                                    window.RedaNotificaciones.esperar();
                                }
                            }
                        });

                        // Actualizar contador de mediaciones activas en el submenú vía AJAX
                        const actualizarContadorAdmin = async () => {
                            const adminCountUrl = `${baseUrl}/admin/reda/disputas/count-activas`;
                            const respuesta = await obtenerConteoMediaciones(adminCountUrl);
                            if (respuesta.success) {
                                aplicarTextoContador(respuesta.respuesta);
                            }
                        };
                        actualizarContadorAdmin();
                    }
                }

                // 3. Campanita de Notificaciones / Alertas en el Header del Panel Administrativo
                const labelAlertas = window.RedaAlojamientoJson["Alertas"] || "Alertas";
                const labelMensajes = window.RedaAlojamientoJson["Mensajes"] || "Mensajes";
                const linkAlertas = `${baseUrl}/admin/reda/alertas`;
                const linkMensajes = `${baseUrl}/admin/messages`;
                const roleIdAdmin = Number(window.RedaAdminUser?.roleId);
                const esRolAtencionUsuario = roleIdAdmin === 2;

                const $headerRightNav = $('.app-header .navbar-nav.ms-auto, .navbar-nav.ms-auto');
                if ($headerRightNav.length && !$('#reda-admin-header-bell').length) {
                    const headerBellHtml = `
                        <li class="nav-item me-2 d-flex align-items-center" id="reda-admin-header-bell">
                            <a href="${linkAlertas}" class="nav-link position-relative btn-menu-alertas-header px-2 py-1" title="${labelAlertas}">
                                <i class="fa fa-bell text-secondary f-18"></i>
                                <span id="reda-admin-bell-badge" class="badge bg-danger rounded-pill position-absolute top-0 start-100 translate-middle d-none f-10">0</span>
                            </a>
                        </li>
                    `;
                    $headerRightNav.prepend(headerBellHtml);
                    console.log('Campanita de Alertas inyectada en el header del admin.');

                    // Animación de espera al hacer clic en la campanita
                    $(document).on('click', '.btn-menu-alertas-header', function(e) {
                        if (this.href && !this.target && !e.ctrlKey && !e.metaKey) {
                            if (window.location.pathname === '/admin/reda/alertas') {
                                e.preventDefault();
                                return;
                            }
                            if (window.RedaNotificaciones && typeof window.RedaNotificaciones.esperar === 'function') {
                                window.RedaNotificaciones.esperar();
                            }
                        }
                    });
                }

                // 4. Transformación de la opción "Messages" en Submenú "Mensajes y Alertas"
                const $messagesMenuItem = $('.sidebar-menu a[href*="admin/messages"]').closest('li');

                if (($messagesMenuItem.length || esRolAtencionUsuario) && !$('#menu-mensajes').length) {
                    const labelMensajesYAlertas = window.RedaAlojamientoJson["Mensajes y Alertas"] || "Mensajes y Alertas";
                    const esRutaAlertas = window.location.href.includes('admin/reda/alertas');
                    const esRutaMessages = (window.location.href.includes('admin/messages') || window.location.href.includes('admin/messaging')) && !esRutaAlertas;
                    const esSubmenuMensajesAbierto = esRutaAlertas || esRutaMessages;

                    const mensajesMenuHtml = `
                        <li class="nav-item treeview ${esSubmenuMensajesAbierto ? 'active menu-open' : ''}" id="menu-mensajes">
                            <a href="#" class="nav-link mensajes-toggle ${esSubmenuMensajesAbierto ? 'active' : ''}">
                                <i class="nav-icon fa fa-comments"></i>
                                <p class="reda-mensajes-padre-texto">${labelMensajesYAlertas}<span id="reda-admin-alertas-badge" class="badge bg-danger rounded-pill ms-2 d-none">0</span></p>
                                <i class="fa ${esSubmenuMensajesAbierto ? 'fa-angle-down' : 'fa-angle-left'} nav-arrow pull-right"></i>
                            </a>
                            <ul class="nav nav-treeview treeview-menu ${esSubmenuMensajesAbierto ? '' : 'reda-admin-menu-hidden'}" style="${esSubmenuMensajesAbierto ? 'display: block;' : ''}">
                                <li class="nav-item">
                                    <a href="${linkMensajes}" class="nav-link btn-menu-mensajes-item ${esRutaMessages ? 'active' : ''}">
                                        <i class="far fa-circle nav-icon" style="font-size: 0.65rem;"></i>
                                        <p>${labelMensajes}</p>
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a href="${linkAlertas}" class="nav-link btn-menu-alertas-item d-flex align-items-center ${esRutaAlertas ? 'active' : ''}">
                                        <i class="fa fa-bell nav-icon" style="font-size: 0.75rem;"></i>
                                        <p class="reda-alertas-texto-admin text-start">${labelAlertas}</p>
                                        <span id="reda-admin-sub-alertas-badge" class="badge bg-danger rounded-pill ms-auto d-none">0</span>
                                    </a>
                                </li>
                            </ul>
                        </li>
                    `;

                    if ($messagesMenuItem.length) {
                        $messagesMenuItem.replaceWith(mensajesMenuHtml);
                    } else {
                        const $puntoInsercion = $('#menu-mediaciones').length
                            ? $('#menu-mediaciones')
                            : ($('#menu-negocios').length
                                ? $('#menu-negocios')
                                : $('.sidebar-menu a[href*="admin/properties"]').closest('li'));

                        if ($puntoInsercion.length) {
                            $puntoInsercion.after(mensajesMenuHtml);
                        } else {
                            $('.sidebar-menu').append(mensajesMenuHtml);
                        }
                    }
                    console.log('Submenú "Mensajes y Alertas" habilitado para el administrador actual.');

                    // Toggle interactivo para desplegar y replegar submenú de Mensajes
                    $('#menu-mensajes > .mensajes-toggle').on('click', function(e) {
                        e.preventDefault();
                        e.stopImmediatePropagation();

                        const $liPadre = $(this).closest('#menu-mensajes');
                        const $subMenu = $liPadre.find('.treeview-menu, .nav-treeview');
                        const $flecha = $(this).find('.pull-right');

                        if ($subMenu.is(':visible')) {
                            $subMenu.slideUp('fast');
                            $liPadre.removeClass('active menu-open');
                            $flecha.removeClass('fa-angle-down').addClass('fa-angle-left');
                        } else {
                            $subMenu.slideDown('fast');
                            $liPadre.addClass('active menu-open');
                            $flecha.removeClass('fa-angle-left').addClass('fa-angle-down');
                        }
                    });

                    // Animación de espera al hacer clic en Mensajes
                    $(document).on('click', '.btn-menu-mensajes-item', function(e) {
                        if (this.href && !this.target && !e.ctrlKey && !e.metaKey) {
                            if (window.location.pathname === '/admin/messages') {
                                e.preventDefault();
                                return;
                            }
                            if (window.RedaNotificaciones && typeof window.RedaNotificaciones.esperar === 'function') {
                                window.RedaNotificaciones.esperar();
                            }
                        }
                    });

                    // Animación de espera al hacer clic en Alertas
                    $(document).on('click', '.btn-menu-alertas-item', function(e) {
                        if (this.href && !this.target && !e.ctrlKey && !e.metaKey) {
                            if (window.location.pathname === '/admin/reda/alertas') {
                                e.preventDefault();
                                return;
                            }
                            if (window.RedaNotificaciones && typeof window.RedaNotificaciones.esperar === 'function') {
                                window.RedaNotificaciones.esperar();
                            }
                        }
                    });
                }

                // 5. Función y eventos para sincronización reactiva de contadores de Alertas
                const aplicarConteoAlertas = (count) => {
                    const $bellBadge = $('#reda-admin-bell-badge');
                    const $parentBadge = $('#reda-admin-alertas-badge');
                    const $subBadge = $('#reda-admin-sub-alertas-badge');

                    if (count > 0) {
                        $bellBadge.text(count).removeClass('d-none');
                        $parentBadge.text(count).removeClass('d-none');
                        $subBadge.text(count).removeClass('d-none');
                        $('.reda-alertas-texto-admin').text(`${labelAlertas} (${count})`);
                    } else {
                        $bellBadge.addClass('d-none');
                        $parentBadge.addClass('d-none');
                        $subBadge.addClass('d-none');
                        $('.reda-alertas-texto-admin').text(labelAlertas);
                    }
                };

                const actualizarContadorAlertasAdmin = async () => {
                    try {
                        const urlAlertasCount = `${baseUrl}/admin/reda/alertas/count-no-leidas`;
                        const res = await $.ajax({
                            url: urlAlertasCount,
                            type: 'GET',
                            dataType: 'json'
                        });

                        if (res.success && res.respuesta) {
                            const count = res.respuesta.count || 0;
                            aplicarConteoAlertas(count);
                        }
                    } catch (e) {
                        // Silencioso
                    }
                };

                // Escuchar evento personalizado emitido desde indexAlertas.js
                $(document).on('reda:actualizar-contador-alertas', function(e, data) {
                    if (data && typeof data.conteo !== 'undefined') {
                        aplicarConteoAlertas(data.conteo);
                    }
                });

                // Carga inicial y sondeo periódico de alertas cada 60 segundos
                actualizarContadorAlertasAdmin();
                setInterval(actualizarContadorAlertasAdmin, 60000);

                // 4. Corrección de compatibilidad FontAwesome (FA4 a FA5/6) para iconos del sistema original
                $('.sidebar-menu i.fa-paypal').removeClass('fa').addClass('fab me-2');
                $('.sidebar-menu i.fa-newspaper-o').removeClass('fa fa-newspaper-o').addClass('far fa-newspaper me-2');
                $('.sidebar-menu i.fa-bar-chart-o').removeClass('fa fa-bar-chart-o').addClass('far fa-chart-bar me-2');
                $('.sidebar-menu i.fa-trash-o').removeClass('fa fa-trash-o').addClass('far fa-trash-alt me-2');
            });
        }
    })(jQuery);
}
menuLateralAdmin();