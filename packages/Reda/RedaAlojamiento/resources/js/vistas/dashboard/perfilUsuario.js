/**
 * Prepara la presentación del perfil sin sustituir el formulario, sus validaciones
 * ni los enlaces originales. Las pestañas compartidas permiten desplazarse en
 * móvil; la barra móvil reutiliza los destinos y el menú existentes.
 */

/**
 * Adapta las pestañas compartidas del perfil y mantiene visible la opción activa.
 */
const organizarNavegacionPerfil = () => {
    const navegacion = $('.main-panel nav').filter(function () {
        return $(this).find('a[href$="/users/profile/media"]').length > 0;
    }).first();
    if (!navegacion.length) {
        console.error('No se pudo preparar la navegación del perfil: faltan los enlaces originales.');
        return;
    }

    navegacion.closest('.main-panel').addClass('reda-area-usuario');
    navegacion.addClass('reda-area-usuario__navegacion');
    const iconos = {
        '/users/profile': 'fa-user',
        '/users/profile/media': 'fa-camera',
        '/users/edit-verification': 'fa-shield-alt',
        '/users/security': 'fa-lock'
    };
    navegacion.find('a').each(function () {
        const enlace = $(this);
        const ruta = new URL(this.href, window.location.href).pathname.replace(/\/$/, '');
        const coincidencia = Object.keys(iconos).find((terminacion) => ruta.endsWith(terminacion));
        if (coincidencia) {
            enlace.prepend($('<i aria-hidden="true"></i>').addClass(`fas ${iconos[coincidencia]}`));
        }
        if (enlace.hasClass('secondary-text-color')) enlace.attr('aria-current', 'page');
    });

    const traducciones = window.RedaAlojamientoJson || {};
    const indicacion = $('<p class="reda-area-usuario__deslizar" id="reda-perfil-deslizar"></p>');
    indicacion.append(
        $('<i class="fas fa-arrows-alt-h" aria-hidden="true"></i>'),
        $('<span></span>').text(traducciones['Desliza para ver las demás opciones'] || 'Desliza para ver las demás opciones')
    );
    navegacion.attr('aria-describedby', 'reda-perfil-deslizar').append(indicacion);

    const lista = navegacion.find('ul').get(0);
    const activo = navegacion.find('a[aria-current="page"]').get(0);
    if (lista && activo && window.matchMedia('(max-width: 767.98px)').matches) {
        const limitesLista = lista.getBoundingClientRect();
        const limitesActivo = activo.getBoundingClientRect();
        if (limitesActivo.left < limitesLista.left) {
            lista.scrollLeft += limitesActivo.left - limitesLista.left;
        } else if (limitesActivo.right > limitesLista.right) {
            lista.scrollLeft += limitesActivo.right - limitesLista.right;
        }
    }
};

/**
 * Añade el encabezado, la navegación móvil y las clases visuales al perfil.
 */
const organizarPerfilUsuario = () => {
    const formulario = $('#profile_update');
    if (!formulario.length) return;
    const panel = formulario.closest('.main-panel');
    const navegacion = panel.find('nav').filter(function () {
        return $(this).find('a[href$="/users/profile/media"]').length > 0;
    }).first();
    const tarjeta = formulario.closest('.row.justify-content-center');
    const imagen = $('.header_area .head_avatar').first();

    if (!formulario.length || !navegacion.length || !tarjeta.length || !imagen.length) {
        console.error('No se pudo preparar la presentación del perfil: faltan elementos originales.');
        return;
    }
    if (panel.hasClass('reda-perfil-usuario')) return;

    const traducciones = window.RedaAlojamientoJson || {};
    /** Devuelve la traducción disponible o el texto original en español. */
    const texto = (clave) => traducciones[clave] || clave;
    const enlaceFotos = navegacion.find('a[href$="/users/profile/media"]').first();
    const encabezado = $('<section class="reda-area-usuario__encabezado"></section>');
    const avatar = $('<div class="reda-area-usuario__avatar"></div>');
    const enlaceAvatar = $('<a class="reda-area-usuario__cambiar-foto"></a>')
        .attr('href', enlaceFotos.attr('href'))
        .attr('aria-label', texto('Cambiar fotografía'));
    enlaceAvatar.append($('<i class="fas fa-camera" aria-hidden="true"></i>'));
    avatar.append(imagen.clone().removeClass('head_avatar'), enlaceAvatar);

    const presentacion = $('<div class="reda-area-usuario__presentacion"></div>');
    presentacion.append(
        $('<h1></h1>').text(formulario.find('#first_name').val()),
        $('<p></p>').text(texto('Edita tu perfil y mantén tu información actualizada'))
    );
    encabezado.append(avatar, presentacion);
    formulario.closest('.margin-top-85').addClass('reda-area-usuario-pagina');
    panel.addClass('reda-area-usuario reda-perfil-usuario').prepend(encabezado);

    tarjeta.addClass('reda-area-usuario__tarjeta reda-perfil-usuario__tarjeta');
    const titulo = $('<div class="reda-area-usuario__titulo"></div>');
    const textosTitulo = $('<div></div>').append(
        $('<h2></h2>').text(texto('Información personal')),
        $('<p></p>').text(texto('Tus datos básicos en la plataforma'))
    );
    titulo.append($('<span aria-hidden="true"><i class="fas fa-user"></i></span>'), textosTitulo);
    formulario.prepend(titulo);

    formulario.find('label[for="user_first_name"]').attr('for', 'first_name');
    formulario.find('label[for="user_last_name"]').attr('for', 'last_name');
    formulario.find('label[for="user_email"]').attr('for', 'email');
    formulario.find('label[for="user_phone"]').attr('for', 'phone');
    formulario.find('label[for="user_live"]').attr('for', 'live');
    formulario.find('select[name="details[gender]"]').attr('id', 'user_gender');
    formulario.find('label[for="user_birthdate"]').attr('for', 'user_birthday_month');
    formulario.find('#save_btn').addClass('reda-area-usuario__boton');

    const destinos = [
        { selector: '.header_area .navbar-brand', texto: 'Inicio', icono: 'fa-home' },
        { selector: '.mobile-side a[href$="/properties"]', texto: 'Alojamientos', icono: 'fa-suitcase' },
        { selector: '.mobile-side a[href$="/inbox"]', texto: 'Mensajes', icono: 'fa-comment-alt' },
        { selector: '.mobile-side a[href$="/user/favourite"]', texto: 'Favoritos', icono: 'fa-heart' }
    ];
    const menuMovil = $('#left_modal');
    if (!menuMovil.length || destinos.some((destino) => !$(destino.selector).first().attr('href'))) {
        console.error('No se pudo preparar la navegación móvil del perfil: faltan enlaces originales.');
        return;
    }

    const barraMovil = $('<nav class="reda-area-usuario__barra-movil"></nav>')
        .attr('aria-label', texto('Navegación del usuario'));
    destinos.forEach((destino) => {
        const enlace = $('<a></a>').attr('href', $(destino.selector).first().attr('href'));
        enlace.append(
            $('<i aria-hidden="true"></i>').addClass(`fas ${destino.icono}`),
            $('<span></span>').text(texto(destino.texto))
        );
        barraMovil.append(enlace);
    });
    const mas = $('<button type="button" data-toggle="modal" data-target="#left_modal"></button>');
    mas.append(
        $('<i class="fas fa-ellipsis-h" aria-hidden="true"></i>'),
        $('<span></span>').text(texto('Más'))
    );
    barraMovil.append(mas);
    formulario.closest('.reda-area-usuario-pagina').append(barraMovil);
};

$(function () {
    organizarNavegacionPerfil();
    organizarPerfilUsuario();
});
