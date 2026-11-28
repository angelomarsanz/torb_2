/**
 * Controla la confirmación, la espera y los resultados de ambos reinicios de pruebas.
 */
(( $ ) => {
    'use strict';

    /** Envía la operación y normaliza también las respuestas de error HTTP o de conexión. */
    const solicitarReinicio = (url, datos) => new Promise((resolver) => {
        $.ajax({
            url,
            type: 'POST',
            data: datos,
            dataType: 'json',
            success: (respuesta) => resolver(respuesta),
            error: (error) => {
                const respuesta = error.responseJSON || {};
                resolver({
                    success: false,
                    message: respuesta.message || 'Error al reiniciar mediaciones',
                    mensaje_usuario: respuesta.mensaje_usuario || '',
                    respuesta: respuesta.respuesta || '',
                    code: error.status || 504
                });
            }
        });
    });

    /** Muestra el resultado y los adjuntos pendientes sin cerrar el modal durante la operación. */
    $(function () {
        const $formulario = $('#form-reinicio-mediaciones');
        if (!$formulario.length) return;

        const traducciones = window.RedaAlojamientoJson || {};
        const $estado = $('#estado-reinicio');
        const $boton = $('#confirmar-reinicio');
        const frase = $formulario.attr('data-frase');
        let procesando = false;

        $('#modal-reinicio-mediaciones').on('hide.bs.modal', (evento) => {
            if (procesando) evento.preventDefault();
        });

        $formulario.on('submit', async function (evento) {
            evento.preventDefault();
            if ($('#confirmacion-reinicio').val() !== frase) {
                $estado.text(traducciones['Escriba la frase de confirmación exactamente.'] || 'Escriba la frase de confirmación exactamente.').addClass('text-danger');
                return;
            }
            const datos = $formulario.serialize();
            procesando = true;
            $boton.prop('disabled', true);
            $formulario.find('input, [data-bs-dismiss]').prop('disabled', true);
            const mensajeEspera = frase === 'Estoy seguro de reiniciar las mediaciones'
                ? (traducciones['Se están reiniciando las mediaciones. Por favor espere...'] || 'Se están reiniciando las mediaciones. Por favor espere...')
                : (traducciones['Se están reiniciando las reservaciones y mediaciones. Por favor espere...'] || 'Se están reiniciando las reservaciones y mediaciones. Por favor espere...');
            $estado.removeClass('text-danger').text(mensajeEspera);
            $estado.prepend($('<i class="fa fa-spinner fa-spin me-2" aria-hidden="true"></i>'));
            const respuesta = await solicitarReinicio($formulario.attr('action'), datos);
            procesando = false;
            if (respuesta.success) {
                $estado.text(respuesta.mensaje_usuario);
                $formulario.find('[data-bs-dismiss]').prop('disabled', false);
                const resultado = respuesta.respuesta;
                const resumen = [
                    `${traducciones['Mediaciones'] || 'Mediaciones'}: ${resultado.cantidadDisputas}`,
                    `${traducciones['Mensajes identificados'] || 'Mensajes identificados'}: ${resultado.cantidadMensajes}`,
                    `${traducciones['Alertas'] || 'Alertas'}: ${resultado.alertas}`,
                    `${traducciones['Avisos'] || 'Avisos'}: ${resultado.avisos}`,
                    `${traducciones['Solicitudes de información eliminadas'] || 'Solicitudes de información eliminadas'}: ${resultado.solicitudes}`,
                    `${traducciones['Cuentas reactivadas'] || 'Cuentas reactivadas'}: ${resultado.reactivados}`,
                    `${traducciones['Adjuntos pendientes de eliminar'] || 'Adjuntos pendientes de eliminar'}: ${resultado.adjuntosPendientes}`,
                    `${traducciones['Adjuntos conservados por respaldo histórico'] || 'Adjuntos conservados por respaldo histórico'}: ${resultado.adjuntosConservados}`
                ];
                if (resultado.reservaciones) {
                    resumen.push(
                        `${traducciones['Reservas y consultas'] || 'Reservas y consultas'}: ${resultado.reservaciones.reservas}`,
                        `${traducciones['Mensajes de alojamiento'] || 'Mensajes de alojamiento'}: ${resultado.reservaciones.mensajes}`,
                        `${traducciones['Fechas liberadas'] || 'Fechas liberadas'}: ${resultado.reservaciones.fechas}`,
                        `${traducciones['Reseñas eliminadas'] || 'Reseñas eliminadas'}: ${resultado.reservaciones.resenas}`,
                        `${traducciones['Billeteras reiniciadas'] || 'Billeteras reiniciadas'}: ${resultado.reservaciones.billeteras}`,
                        `${traducciones['Comprobantes identificados'] || 'Comprobantes identificados'}: ${resultado.reservaciones.comprobantes}`
                    );
                }
                $('#resultado-reinicio').text(`${respuesta.mensaje_usuario} ${resumen.join('; ')}.`);
                $formulario.find('input').prop('disabled', true);
            } else {
                $estado.addClass('text-danger').text(respuesta.mensaje_usuario || traducciones['No se pudo completar el reinicio. Revise el registro y actualice la página antes de volver a intentarlo; los datos podrían haberse reiniciado parcialmente.'] || 'No se pudo completar el reinicio. Revise el registro y actualice la página antes de volver a intentarlo; los datos podrían haberse reiniciado parcialmente.');
                $formulario.find('[data-bs-dismiss]').prop('disabled', false);
            }
        });
    });
})(jQuery);
