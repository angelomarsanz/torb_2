/** Selecciona archivos acumulativos para solicitudes y respuestas privadas de mediación. */

/** Gestiona miniaturas, límites, eliminación y liberación de URL temporales en un modal. */
export const crearSelectorAdjuntosInformacion = ($modal) => {
    const trans = window.RedaAlojamientoJson || {};
    const archivos = [];
    const $entrada = $modal.find('.reda-entrada-adjuntos');
    const $lista = $modal.find('.reda-adjuntos-informacion');
    const $error = $modal.find('.reda-error-adjuntos');

    /** Dibuja los archivos seleccionados y permite eliminar cada uno. */
    const renderizar = () => {
        $lista.empty();
        $modal.find('.reda-adjuntar-informacion').text(archivos.length
            ? (trans["Adjuntar más archivos"] || "Adjuntar más archivos")
            : (trans["Adjuntar archivos"] || "Adjuntar archivos"));
        archivos.forEach((adjunto, indice) => {
            const $tarjeta = $('<div class="reda-adjunto-informacion"></div>');
            if (adjunto.url) {
                $('<img class="reda-adjunto-miniatura" alt="">').attr('src', adjunto.url).appendTo($tarjeta);
            } else {
                $('<div class="reda-adjunto-miniatura reda-adjunto-pdf" aria-hidden="true"><i class="far fa-file-pdf"></i><span>PDF</span></div>').appendTo($tarjeta);
            }
            $('<span class="reda-adjunto-nombre"></span>').text(adjunto.archivo.name).appendTo($tarjeta);
            $('<button type="button" class="reda-adjunto-eliminar"><span aria-hidden="true">&times;</span></button>')
                .attr('aria-label', (trans["Eliminar archivo"] || "Eliminar archivo") + ': ' + adjunto.archivo.name)
                .on('click', () => {
                    if (adjunto.url) URL.revokeObjectURL(adjunto.url);
                    archivos.splice(indice, 1);
                    $error.text('');
                    renderizar();
                }).appendTo($tarjeta);
            $lista.append($tarjeta);
        });
    };

    $modal.find('.reda-adjuntar-informacion').on('click', () => $entrada.trigger('click'));
    $entrada.on('change', function () {
        const seleccion = Array.from(this.files);
        this.value = '';
        if (!seleccion.length) return;
        if (archivos.length + seleccion.length > 5 || seleccion.some(archivo =>
            !/\.(jpe?g|png|webp|pdf)$/i.test(archivo.name) || archivo.size > 10 * 1024 * 1024)) {
            $error.text(trans["Seleccione hasta 5 archivos JPG, PNG, WebP o PDF de máximo 10 MB cada uno."] || "Seleccione hasta 5 archivos JPG, PNG, WebP o PDF de máximo 10 MB cada uno.");
            return;
        }
        $error.text('');
        seleccion.forEach(archivo => archivos.push({
            archivo,
            url: /\.(jpe?g|png|webp)$/i.test(archivo.name) ? URL.createObjectURL(archivo) : null
        }));
        renderizar();
    });

    return {
        /** Agrega todos los archivos conservados al formulario. */
        agregarA(datos) {
            archivos.forEach(adjunto => datos.append('archivos[]', adjunto.archivo));
        },
        /** Indica cuántos archivos hay seleccionados. */
        cantidad() {
            return archivos.length;
        },
        /** Libera los recursos al cerrar el modal. */
        limpiar() {
            archivos.forEach(adjunto => { if (adjunto.url) URL.revokeObjectURL(adjunto.url); });
            archivos.length = 0;
        }
    };
};
