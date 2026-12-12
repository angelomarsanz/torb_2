/**
 * Construye la navegación móvil del área de usuario con enlaces y modal existentes.
 */

/** Añade la barra móvil sin sustituir el menú original. */
export const agregarBarraMovilUsuario = (pagina, inicioEnPanel = false) => {
    const texto = (clave) => (window.RedaAlojamientoJson || {})[clave] || clave;
    const destinos = [
        { selector: inicioEnPanel ? '.mobile-side a[href$="/dashboard"]' : '.header_area .navbar-brand', texto: 'Inicio', icono: 'fa-home' },
        { selector: '.mobile-side a[href$="/properties"]', texto: 'Alojamientos', icono: 'fa-suitcase' },
        { selector: '.mobile-side a[href$="/inbox"]', texto: 'Mensajes', icono: 'fa-comment-alt' },
        { selector: '.mobile-side a[href$="/user/favourite"]', texto: 'Favoritos', icono: 'fa-heart' }
    ];
    if (!$('#left_modal').length || destinos.some((destino) => !$(destino.selector).first().attr('href'))) {
        console.error('No se pudo preparar la navegación móvil del usuario: faltan enlaces originales.');
        return;
    }

    const barra = $('<nav class="reda-area-usuario__barra-movil"></nav>')
        .attr('aria-label', texto('Navegación del usuario'));
    destinos.forEach((destino, indice) => {
        const enlace = $('<a></a>').attr('href', $(destino.selector).first().attr('href'));
        if (inicioEnPanel && indice === 0) enlace.attr('aria-current', 'page');
        enlace.append(
            $('<i aria-hidden="true"></i>').addClass(`fas ${destino.icono}`),
            $('<span></span>').text(texto(destino.texto))
        );
        barra.append(enlace);
    });
    const mas = $('<button type="button" data-toggle="modal" data-target="#left_modal"></button>');
    mas.append(
        $('<i class="fas fa-ellipsis-h" aria-hidden="true"></i>'),
        $('<span></span>').text(texto('Más'))
    );
    barra.append(mas);
    pagina.append(barra);
};

/**
 * Añade el encabezado común del área de usuario (avatar, título y subtítulo) usando
 * el avatar original de la cabecera y el enlace existente de fotografías.
 * @param {jQuery} contenedor Elemento donde se antepone el encabezado.
 * @param {string} titulo Título ya traducido.
 * @param {string} subtitulo Subtítulo ya traducido.
 */
export const agregarEncabezadoArea = (contenedor, titulo, subtitulo) => {
    const texto = (clave) => (window.RedaAlojamientoJson || {})[clave] || clave;
    const imagen = $('.header_area .head_avatar').first();
    const enlacePerfil = $('.mobile-side a[href$="/users/profile"]').first();
    if (!imagen.length || !enlacePerfil.length) {
        console.error('No se pudo preparar el encabezado del área de usuario: faltan el avatar o el enlace del perfil.');
        return;
    }
    const avatar = $('<div class="reda-area-usuario__avatar"></div>');
    const fotos = $('<a class="reda-area-usuario__cambiar-foto"></a>')
        .attr({ href: `${enlacePerfil.attr('href').replace(/\/+$/, '')}/media`, 'aria-label': texto('Cambiar fotografía') })
        .append('<i class="fas fa-camera" aria-hidden="true"></i>');
    avatar.append(imagen.clone().removeClass('head_avatar'), fotos);
    const presentacion = $('<div class="reda-area-usuario__presentacion"></div>').append(
        $('<h1></h1>').text(titulo),
        $('<p></p>').text(subtitulo)
    );
    contenedor.prepend($('<section class="reda-area-usuario__encabezado"></section>').append(avatar, presentacion));
};
