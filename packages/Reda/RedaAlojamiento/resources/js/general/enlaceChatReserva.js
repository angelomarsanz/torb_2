/**
 * Añade a una tarjeta de reserva el enlace al chat con su contraparte.
 */

/** Inserta el enlace accesible al Inbox usando el identificador de la reserva. */
export const agregarEnlaceChatReserva = (tarjeta, datos, nombreContraparte) => {
    const idReserva = tarjeta.attr('data-reda-reserva-id');
    if (!/^\d+$/.test(idReserva)) {
        console.error('No se pudo añadir el enlace al chat: identificador de reservación inválido.');
        return;
    }

    const texto = (clave) => (window.RedaAlojamientoJson || {})[clave] || clave;
    const etiqueta = nombreContraparte
        ? texto('Enviar mensaje a :nombre').replace(':nombre', () => nombreContraparte)
        : texto('Enviar mensaje');
    const enlace = $('<a class="btn-reda-chat-soft-v2"></a>')
        .attr({ href: `${APP_URL}/inbox?id=${encodeURIComponent(idReserva)}`, 'aria-label': etiqueta })
        .append('<i class="far fa-comment-alt" aria-hidden="true"></i> ')
        .append($('<span></span>').text(texto('Enviar mensaje')));
    datos.append($('<div class="reda-chat-btn reda-reservaciones-usuario__mensaje"></div>').append(enlace));
};
