/**
 * Prepara las cuatro pantallas del perfil sin sustituir formularios, validaciones
 * ni enlaces. Comparte el encabezado, las pestañas y la navegación móvil reutilizable;
 * presenta opciones de archivo y cámara con vista previa y comprobación de formato.
 * En el formulario de datos personales bloquea nombres, apellidos y fecha de nacimiento cuando la identidad
 * está verificada (window.RedaDatosIdentidadBloqueados, definido por el servidor). El servidor hace cumplir
 * el bloqueo de todos modos; aquí solo se evita que el usuario intente editarlos.
 */

import { agregarBarraMovilUsuario } from '../../general/navegacionUsuario.js';

/** Devuelve la traducción disponible o el texto original en español. */
const textoPerfil = (clave) => (window.RedaAlojamientoJson || {})[clave] || clave;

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

    const indicacion = $('<p class="reda-area-usuario__deslizar" id="reda-perfil-deslizar"></p>');
    indicacion.append(
        $('<i class="fas fa-arrows-alt-h" aria-hidden="true"></i>'),
        $('<span></span>').text(textoPerfil('Desliza para ver las demás opciones'))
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
    return navegacion;
};

/**
 * Añade el encabezado común con el avatar y el enlace originales del usuario.
 */
const organizarEncabezadoPerfil = (navegacion) => {
    const imagen = $('.header_area .head_avatar').first();
    if (!imagen.length) {
        console.error('No se pudo mostrar el encabezado del perfil: falta el avatar original.');
        return;
    }
    const enlaceFotos = navegacion.find('a[href$="/users/profile/media"]').first();
    const encabezado = $('<section class="reda-area-usuario__encabezado"></section>');
    const avatar = $('<div class="reda-area-usuario__avatar"></div>');
    const enlaceAvatar = $('<a class="reda-area-usuario__cambiar-foto"></a>')
        .attr('href', enlaceFotos.attr('href'))
        .attr('aria-label', textoPerfil('Cambiar fotografía'));
    enlaceAvatar.append($('<i class="fas fa-camera" aria-hidden="true"></i>'));
    avatar.append(imagen.clone().removeClass('head_avatar'), enlaceAvatar);

    const presentacion = $('<div class="reda-area-usuario__presentacion"></div>');
    presentacion.append(
        $('<h1></h1>').text($('#profile_update #first_name').val() || imagen.attr('alt')),
        $('<p></p>').text(textoPerfil('Edita tu perfil y mantén tu información actualizada'))
    );
    encabezado.append(avatar, presentacion);
    navegacion.before(encabezado);
};

/** Adapta el selector de fotografía y envía el archivo elegido con el nombre original. */
const organizarSelectorFotoPerfil = (formulario) => {
    const campo = formulario.find('#profile_image');
    const columna = campo.parent();
    const nombreCampo = campo.attr('name');
    if (!campo.length || !nombreCampo || !formulario.find('#up_button').length) {
        console.error('No se pudo preparar el selector de fotografía del perfil.');
        return;
    }

    const selector = $('<div class="reda-kyc-archivo reda-area-usuario__selector-foto"></div>');
    const etiqueta = $('<label class="reda-kyc-archivo__selector" for="profile_image"></label>');
    const vista = $('<span class="reda-kyc-archivo__vista"><i class="fa fa-camera" aria-hidden="true"></i></span>');
    const nombre = $('<span class="reda-kyc-archivo__nombre" aria-live="polite"></span>')
        .text(textoPerfil('Elegir archivo'));
    const camara = $('<input type="file" id="reda-perfil-foto-camara" class="reda-kyc-archivo__input" accept="image/*" capture="user">');
    const etiquetaCamara = $('<label class="reda-kyc-archivo__selector" for="reda-perfil-foto-camara"></label>')
        .append('<span class="reda-kyc-archivo__vista"><i class="fa fa-camera" aria-hidden="true"></i></span>')
        .append($('<span class="reda-kyc-archivo__nombre"></span>').text(textoPerfil('Tomar foto')));
    const ayuda = $('<small id="reda-perfil-foto-ayuda" class="reda-area-usuario__foto-ayuda"></small>')
        .text(textoPerfil('Formatos admitidos: JPG, JPEG, PNG y GIF.'));
    const error = $('<div id="reda-perfil-foto-error" class="reda-area-usuario__foto-error" role="alert"></div>');

    campo.removeClass('form-control').addClass('reda-kyc-archivo__input');
    campo.add(camara).attr('aria-describedby', 'reda-perfil-foto-ayuda reda-perfil-foto-error');
    etiqueta.append(vista, nombre);
    selector.append(campo, etiqueta, camara, etiquetaCamara, ayuda, error);
    columna.removeClass('col-md-6').addClass('col-md-12').append(selector);
    formulario.find('#up_button').parent().removeClass('col-md-3').addClass('col-md-12 p-0');

    let urlVista = null;
    let campoActivo = campo;
    campo.add(camara).on('change', function () {
        const archivo = this.files && this.files[0];
        if (!archivo && this !== campoActivo[0]) return;

        if (archivo && this !== campoActivo[0]) {
            campoActivo.val('').removeAttr('name');
            campoActivo = $(this).attr('name', nombreCampo);
        }
        if (urlVista) URL.revokeObjectURL(urlVista);
        urlVista = null;
        error.text('');
        campo.add(camara).removeAttr('aria-invalid');
        vista.empty();
        if (!archivo) {
            vista.append('<i class="fa fa-camera" aria-hidden="true"></i>');
            nombre.text(textoPerfil('Elegir archivo'));
            return;
        }
        nombre.text(archivo.name);
        if (archivo.type.startsWith('image/')) {
            urlVista = URL.createObjectURL(archivo);
            vista.append($('<img alt="">').attr('src', urlVista));
        } else {
            vista.append('<i class="fa fa-camera" aria-hidden="true"></i>');
        }
    });

    formulario.on('submit', function (evento) {
        const archivo = campoActivo[0].files && campoActivo[0].files[0];
        if (!archivo || !/\.(jpg|jpeg|png|gif)$/.test(archivo.name)) {
            evento.preventDefault();
            evento.stopPropagation();
            error.text(textoPerfil(archivo
                ? 'Elige una imagen JPG, JPEG, PNG o GIF con extensión en minúsculas.'
                : 'Selecciona una fotografía antes de subirla.'));
            campoActivo.attr('aria-invalid', 'true').trigger('focus');
        }
    });
    window.addEventListener('pagehide', (evento) => {
        if (!evento.persisted && urlVista) URL.revokeObjectURL(urlVista);
    });
};

/** Aplica las tarjetas a los controles existentes de fotos, verificación y contraseña. */
const organizarSeccionesPerfil = (navegacion) => {
    const panel = navegacion.closest('.main-panel');
    const fotos = panel.find('#ajax_upload');
    const verificaciones = panel.find('.edit-verifications-list');
    const contrasena = panel.find('#change_pass');

    if (fotos.length) {
        fotos.closest('.row.border').addClass('reda-area-usuario__tarjeta reda-area-usuario__fotos');
        fotos.find('#up_button').addClass('reda-area-usuario__boton');
        organizarSelectorFotoPerfil(fotos);
    }
    if (verificaciones.length) {
        panel.addClass('reda-area-usuario--verificaciones');
    }
    if (contrasena.length) {
        contrasena.addClass('reda-area-usuario__tarjeta reda-area-usuario__contrasena');
        contrasena.find('#save_btn').addClass('reda-area-usuario__boton');
        ['old_password', 'new_password', 'user_password_confirmation'].forEach((id) => {
            const campo = contrasena.find(`#${id}`);
            campo.closest('.form-group').find('label').attr('for', id);
        });
    }
};

/**
 * Bloquea los controles de identidad del formulario cuando el usuario tiene la identidad verificada y
 * muestra el motivo. Los campos de texto quedan de solo lectura (se siguen enviando); los selectores de la
 * fecha se deshabilitan y el servidor restituye su valor guardado.
 *
 * @param {jQuery} formulario Formulario original #profile_update.
 * @param {jQuery} titulo     Encabezado de la tarjeta, tras el cual se coloca el aviso.
 */
const bloquearDatosIdentidad = (formulario, titulo) => {
    const bloqueados = Array.isArray(window.RedaDatosIdentidadBloqueados) ? window.RedaDatosIdentidadBloqueados : [];
    const bloqueaNombres = bloqueados.includes('nombres');
    const bloqueaFecha = bloqueados.includes('fecha_nacimiento');
    if (!bloqueaNombres && !bloqueaFecha) return;

    /** Marca el control y agrega el candado a la etiqueta de su grupo (una vez por grupo). */
    const marcar = (campos) => {
        campos.addClass('reda-campo-bloqueado').attr('aria-describedby', 'reda-aviso-identidad');
        campos.closest('.form-group').each(function () {
            $(this).find('label').first().append(
                $('<i class="fas fa-lock reda-campo-bloqueado__icono" aria-hidden="true"></i>')
            );
        });
    };

    if (bloqueaNombres) {
        marcar(formulario.find('#first_name, #last_name').prop('readonly', true).attr('aria-readonly', 'true'));
    }
    if (bloqueaFecha) {
        marcar(formulario.find('#user_birthday_month, #user_birthday_day, #user_birthday_year').prop('disabled', true));
    }

    const aviso = $('<div class="reda-perfil-usuario__aviso-identidad" id="reda-aviso-identidad" role="note"></div>');
    aviso.append(
        $('<span aria-hidden="true"><i class="fas fa-shield-alt"></i></span>'),
        $('<p></p>').text(textoPerfil(
            'Tu identidad está verificada, por eso tu nombre, apellidos y fecha de nacimiento no se pueden modificar. Si alguno es incorrecto, contacta a soporte.'
        ))
    );
    titulo.after(aviso);
};

/**
 * Aplica la tarjeta y las asociaciones de etiquetas al formulario original.
 */
const organizarPerfilUsuario = () => {
    const formulario = $('#profile_update');
    if (!formulario.length) return;
    const panel = formulario.closest('.main-panel');
    const tarjeta = formulario.closest('.row.justify-content-center');
    if (!tarjeta.length) {
        console.error('No se pudo preparar la presentación del perfil: falta el formulario original.');
        return;
    }
    if (panel.hasClass('reda-perfil-usuario')) return;
    panel.addClass('reda-perfil-usuario');

    tarjeta.addClass('reda-area-usuario__tarjeta reda-perfil-usuario__tarjeta');
    const titulo = $('<div class="reda-area-usuario__titulo"></div>');
    const textosTitulo = $('<div></div>').append(
        $('<h2></h2>').text(textoPerfil('Información personal')),
        $('<p></p>').text(textoPerfil('Tus datos básicos en la plataforma'))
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
    bloquearDatosIdentidad(formulario, titulo);
};

$(function () {
    const navegacion = organizarNavegacionPerfil();
    if (!navegacion) return;
    const pagina = navegacion.closest('.margin-top-85');
    pagina.addClass('reda-area-usuario-pagina');
    organizarEncabezadoPerfil(navegacion);
    organizarSeccionesPerfil(navegacion);
    agregarBarraMovilUsuario(pagina);
    organizarPerfilUsuario();
});
