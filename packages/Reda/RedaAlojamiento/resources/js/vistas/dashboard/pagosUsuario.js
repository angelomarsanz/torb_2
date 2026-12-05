/**
 * Organiza la navegación de pagos y sitúa el botón de retiro junto a la billetera,
 * conservando los enlaces y controles originales y usando los estilos de botones del proyecto.
 */

/**
 * Reubica los controles originales y aplica la apariencia común a los enlaces de pagos.
 */
const organizarPagosUsuario = () => {
    const navegacion = $('.main-panel nav.list-bacground').filter(function () {
        return $(this).find('a[href$="/users/payout-list"]').length
            && $(this).find('a[href$="/users/payout"]').length;
    }).first();
    if (!navegacion.length || navegacion.hasClass('reda-billetera-pagos')) return;

    const enlaces = navegacion.find('a[href$="/users/payout-list"], a[href$="/users/payout"]');
    const billetera = navegacion.find('li').filter(function () {
        return $(this).find('span').length > 0;
    }).first();
    if (enlaces.length !== 2 || !billetera.length) return;

    const botones = $('<div class="reda-navegacion-pagos"></div>');
    enlaces.each(function () {
        const enlace = $(this);
        if (enlace.hasClass('secondary-text-color')) enlace.attr('aria-current', 'page');
        enlace.removeClass('text-color secondary-text-color text-color-hover font-weight-700')
            .addClass('btn vbtn-outline-success text-14 font-weight-700 reda-navegacion-pagos__boton');
        botones.append(enlace.detach());
    });

    billetera.detach();
    navegacion.before(botones);
    navegacion.addClass('reda-billetera-pagos').empty().append(billetera);

    const retiro = $('.main-panel button[data-target="#exampleModal"], .main-panel button.no-payout').first();
    if (retiro.length) {
        const contenedorAnterior = retiro.parent();
        const icono = retiro.find('i').detach().addClass('ml-2');
        retiro.empty().text(window.RedaAlojamientoJson["Retirar fondos"] || "Retirar fondos").append(icono);
        navegacion.append(retiro.detach());
        if (!contenedorAnterior.children().length) contenedorAnterior.remove();
    }
};

$(organizarPagosUsuario);
