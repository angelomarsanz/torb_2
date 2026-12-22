/**
 * Resumen: Agrega al formulario del administrador /admin/edit-customer/{id} los datos del perfil del cliente que
 * el formulario original no tiene: género, dónde vive, fecha de nacimiento, tipo y número de documento y
 * descripción. Los campos se envían como perfil_cliente[...] junto con el formulario y los guarda en el servidor
 * el middleware GuardarPerfilClienteAdmin (solo si el cliente se guarda correctamente). El administrador puede
 * corregir estos datos aunque el cliente tenga la identidad verificada. Los valores guardados y las opciones del
 * desplegable los define el servidor en window.RedaPerfilClienteAdmin.
 */
(function ($) {
    'use strict';

    const $formulario = $('#edit_customer');
    const datos = window.RedaPerfilClienteAdmin;
    if (!$formulario.length || !datos || !datos.valores || !Array.isArray(datos.tipos)) return;

    $(function () {
        const t = (clave) => (window.RedaAlojamientoJson || {})[clave] || clave;
        const valores = datos.valores;
        const referencia = $formulario.find('#password').closest('.settings-field-row');
        if (!referencia.length || $('#reda-perfil-cliente').length) return;

        const hoy = new Date();
        const maximo = `${hoy.getFullYear()}-${String(hoy.getMonth() + 1).padStart(2, '0')}-${String(hoy.getDate()).padStart(2, '0')}`;

        /** Fila con la misma estructura que las del formulario original. */
        const fila = (id, etiqueta, control) => $('<div class="settings-field-row"></div>').append(
            $('<label class="settings-field-label"></label>').attr('for', id).text(etiqueta),
            $('<div class="settings-field-input"></div>').append(control)
        );
        const nombre = (campo) => `perfil_cliente[${campo}]`;

        const genero = $('<select class="form-select settings-input" id="perfil_genero"></select>').attr('name', nombre('genero'))
            .append($('<option value=""></option>').text(t('Sin especificar')));
        const etiquetasGenero = { Male: t('Hombre'), Female: t('Mujer'), Other: t('Otro') };
        (datos.generos || []).forEach((g) => {
            genero.append($('<option></option>').val(g).text(etiquetasGenero[g] || g).prop('selected', g === valores.genero));
        });

        const vive = $('<input type="text" class="form-control settings-input" id="perfil_vive" maxlength="255">')
            .attr('name', nombre('vive')).val(valores.vive);

        const nacimiento = $('<input type="date" class="form-control settings-input" id="perfil_fecha_nacimiento" min="1900-01-01">')
            .attr({ name: nombre('fecha_nacimiento'), max: maximo }).val(valores.fecha_nacimiento);

        const tipo = $('<select class="form-select settings-input" id="perfil_tipo_documento"></select>').attr('name', nombre('tipo_documento'))
            .append($('<option value=""></option>').text(t('Selecciona el tipo de documento')));
        datos.tipos.forEach((opcion) => {
            tipo.append($('<option></option>').val(opcion.clave).text(opcion.etiqueta).prop('selected', opcion.clave === valores.tipo_documento));
        });

        const numero = $('<input type="text" class="form-control settings-input" id="perfil_numero_documento" maxlength="30" autocomplete="off">')
            .attr({ name: nombre('numero_documento'), placeholder: t('Ejemplo: V-12345678, E-123456789 o J-405123456789') })
            .val(valores.numero_documento);

        const descripcion = $('<textarea class="form-control settings-input" id="perfil_descripcion" rows="3" maxlength="5000"></textarea>')
            .attr('name', nombre('descripcion')).val(valores.descripcion);

        const encabezado = $('<div class="settings-field-row" id="reda-perfil-cliente"></div>').append(
            $('<div class="w-100"></div>').append(
                $('<h6 class="mb-1"></h6>').text(t('Datos del perfil del cliente')),
                $('<p class="text-muted f-12 mb-0"></p>').text(t('Puedes corregirlos aunque el cliente tenga la identidad verificada; el cliente no puede cambiar su nombre, fecha de nacimiento ni documento desde su cuenta.'))
            )
        );

        referencia.before(
            encabezado,
            fila('perfil_genero', t('Género'), genero),
            fila('perfil_vive', t('Dónde vive'), vive),
            fila('perfil_fecha_nacimiento', t('Fecha de nacimiento'), nacimiento),
            fila('perfil_tipo_documento', t('Tipo de documento'), tipo),
            fila('perfil_numero_documento', t('Número de documento'), numero),
            fila('perfil_descripcion', t('Descripción'), descripcion)
        );
    });
})(jQuery);
