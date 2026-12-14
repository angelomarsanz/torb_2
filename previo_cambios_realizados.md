# Registro previo de cambios en curso
- **Fecha:** 13 de diciembre de 2026.
- **Tarea:** Adaptar la página de mediaciones al diseño del área de usuario.
- **Avance:** se actualizó `indexDisputas.js` para reutilizar encabezado y barra móvil y `main.scss` para presentar pestañas, tarjetas, cronograma y chat; se verificaron la estructura real y filtros en Vesta. Pendientes compilación y prueba visual y funcional completa. La lista de subida no se modificó.

- **Fecha:** 13 de diciembre de 2026.
- **Tarea:** Corregir la selección del panel en las páginas de calificaciones de negocios.
- **Avance:** el script selecciona el panel de la columna principal en lugar del menú lateral. Probado temporalmente en las dos páginas de Vesta; pendiente subir y compilar. La lista de subida no se modificó.

- **Fecha:** 13 de diciembre de 2026.
- **Tarea:** Adaptar las páginas de material QR y calificaciones de negocios al área de usuario.
- **Avance:** nuevo `interfazCalificacionesNegocio.js`, estilos, traducciones, integración y manual actualizados. Probados controles en estructuras simuladas; pendientes compilación y pruebas visuales y funcionales en Vesta. La lista de subida no se modificó.

- **Fecha:** 13 de diciembre de 2026.
- **Tarea:** Adaptar las reseñas recibidas y realizadas al diseño del área de usuario.
- **Avance:** nuevo `resenasUsuario.js`, estilos, traducciones, integración, manual y lista de subida actualizados. Se probaron vistas, pestañas, estado vacío y modal en estructuras simuladas; pendiente compilar y verificar en Vesta.

- **Fecha:** 13 de diciembre de 2026.
- **Tarea:** Adaptar `/user/favourite` al diseño del área de usuario.
- **Avance:** nuevo `favoritosUsuario.js`, estilos, traducciones, integración, manual y lista de subida actualizados. Se probaron tarjetas, estado vacío y control original con respuestas simuladas; pendiente compilar y verificar en Vesta.

- **Fecha:** 13 de diciembre de 2026.
- **Tarea:** Adaptar al nuevo diseño los pasos de creación y edición del negocio del plugin.
- **Avance:** nuevo `interfazPasosNegocio.js`, integración en el script existente, estilos compartidos, traducciones, manual y lista de subida actualizados. Se probaron estructuras simuladas; pendiente compilar y verificar en Vesta.

- **Fecha:** 13 de diciembre de 2026.
- **Tarea:** Adaptar la creación y los pasos de publicación de alojamientos al diseño del área de usuario.
- **Avance:** nuevo `publicacionAlojamiento.js`, estilos, traducciones, integración, manual y lista de subida actualizados. Validación simulada realizada; pendiente compilar y probar el flujo completo en Vesta.

- **Fecha:** 13 de diciembre de 2026.
- **Tarea:** Corregir la activación del diseño del índice de negocios.
- **Avance:** `indexExperiencias.js` localiza la barra del listado en lugar del enlace de creación inyectado en el menú. Documentación actualizada; pendiente subir, compilar y verificar en Vesta.

- **Fecha:** 13 de diciembre de 2026.
- **Tarea:** Aplicar el diseño del área de usuario al índice de negocios.
- **Avance:** actualizados `indexExperiencias.js`, `main.scss`, traducciones, manual y manifiesto. Scripts y eliminación simulados; pendiente compilar y probar en Vesta.

- **Fecha:** 13 de diciembre de 2026.
- **Tarea:** Aplicar el diseño del área de usuario a `/trips/active`.
- **Avance:** nuevo `viajesUsuario.js`, estilos compartidos, traducciones, carga y compilación integradas; manual y manifiesto actualizados. Scripts comprobados en página simulada; pendiente compilar y probar en Vesta.

- **Fecha:** 12 de diciembre de 2026.
- **Tarea:** Evitar que el estado vacío de `/my-bookings` bloquee el filtro.
- **Avance:** `main.scss` devuelve el estado vacío al flujo normal en la página de reservaciones; documentación actualizada. Pendiente compilar y verificar en Vesta.

- **Fecha:** 12 de diciembre de 2026.
- **Tarea:** Aplicar el diseño del área de usuario a `/my-bookings`.
- **Avance:** nuevo `reservacionesUsuario.js`, estilos compartidos, traducciones, carga y compilación integradas; manual y manifiesto actualizados. Scripts comprobados con estructura simulada, incluido «Ver reserva»; pendiente compilar y probar en Vesta.

- **Fecha:** 12 de diciembre de 2026.
- **Tarea:** Aplicar el diseño del área de usuario a `/properties`.
- **Avance:** nuevo `alojamientosUsuario.js`, estilos en `main.scss`, traducciones, carga en `main_footer.blade.php` y compilación en `webpack.mix.js`; actualizados manual y manifiesto. JavaScript comprobado con estructura simulada, incluidos filtro y estado vacío; pendiente compilar y probar en Vesta.

- **Fecha:** 12 de diciembre de 2026.
- **Tarea:** Corregir visibilidad inicial del panel de reserva en Inbox móvil.
- **Avance:** la vista oculta por defecto el panel móvil con Bootstrap; `inbox.js` sincroniza su visibilidad con la apertura, el regreso y la carga. El manifiesto incluye ahora la vista. Probados los estados con Bootstrap en una estructura simulada; pendientes subida, compilación y prueba en Vesta.

- **Fecha:** 12 de diciembre de 2026.
- **Tarea:** Mostrar los datos de reserva solo dentro de la conversación abierta en Inbox móvil.
- **Avance:** `main.scss` condiciona la tarjeta al estado del chat; `inbox.js` evita mostrar datos anteriores durante la carga y descarta respuestas de selecciones anteriores. La lista de subida ya incluye ambos archivos.
- **Validación:** selector probado con estructura simulada en cinco tamaños; pendientes compilación y prueba funcional en Vesta.

- **Fecha:** 12 de diciembre de 2026.
- **Tarea:** Diseño del área de usuario en `/inbox`.
- **Avance:** Modificados `navegacionUsuario.js`, `inbox.js`, `main.scss` y `es.json`; documentación actualizada. Pendiente compilar y probar en Vesta.
- **Corrección posterior:** el selector de `inbox.js` parte del título para evitar el panel lateral; `messages.blade.php` deja de cargar el script de Enter antes de jQuery y conserva el manejador delegado de Reda. Pendiente subir, compilar y verificar en Vesta.

- **Fecha:** 12 de diciembre de 2026.
- **Tarea:** Rediseño de la página de resultados `/search` con el diseño del home.
- **Avance:** Modificados `resources/views/search/view.blade.php`, `public/js/map-search.js`, `packages/Reda/RedaAlojamiento/resources/sass/main.scss` y `resources/lang/es.json`.
- **Cierre:** Actualizados `LOG_DESARROLLO_REDA.md`, `manual_tecnico_plugin_reda_alojamiento.md`, `lista_archivos_aplicacion.md` y el manifiesto `subir_archivos_puntuales.sh`. Pendientes subida, compilación del SCSS (`./compilar.sh`) y prueba en Vesta.

- **Fecha:** 11 de diciembre de 2026.
- **Tarea:** Añadir el estado y teléfono de la contraparte al modal «Ver reserva», para anfitrión y huésped.
- **Respaldo:** `documentacion-torbian-2/BD/appvac_torbDev2-20261211-1853.sql`, generado internamente a las 17:53:30. Hay dos reservas pendientes, sin relaciones huérfanas ni participantes eliminados; sus participantes tienen teléfono. Existen usuarios sin teléfono cuyo formato contiene solo el prefijo.
- **Avance:** Modificados `src/Http/Controllers/General/RedaBookingController.php`, `resources/js/vistas/frontend/verDetalleReservaModal.js` y `resources/lang/es.json`: estado visible y teléfono de la contraparte, con alternativa si no está disponible. Sin cambios de datos ni migraciones.
- **Pruebas preparadas:** `tests/Feature/DetalleReservaAnfitrionTest.php` cubre anfitrión, huésped, estado, teléfono faltante o solo con prefijo y rechazo de terceros. Pendientes documentación y comprobaciones estáticas.
- **Cierre:** Actualizados `LOG_DESARROLLO_REDA.md`, `manual_tecnico_plugin_reda_alojamiento.md` y el manifiesto `subir_archivos_puntuales.sh`. Sintaxis revisada; pendientes subida, compilación y prueba en Vesta.

- **Fecha:** 10 de diciembre de 2026.
- **Tarea:** ofrecer una opción directa para tomar la foto del perfil en Chrome para Android.
- **Avance:** `perfilUsuario.js` incorpora un campo de cámara con `capture="user"` y conserva el campo de archivo; se mantiene una única selección bajo el nombre original. Actualizados `main.scss`, `es.json`, manual y log; el manifiesto ya contiene las rutas.
- **Verificación:** VS Code no informó errores en JS, SCSS ni JSON y `git diff --check` pasó. Pendiente compilar y probar cámara, selección, cancelación y envío en Vesta con Android.

- **Fecha:** 10 de diciembre de 2026.
- **Tarea:** modernizar el selector de fotografía de `/users/profile/media` con el estilo del formulario manual de KYC.
- **Avance:** `perfilUsuario.js` conserva el formulario y campo existentes, presenta selector y vista previa y comprueba la extensión admitida antes del envío; `main.scss` reutiliza los estilos KYC y `es.json` aporta mensajes. Actualizados manual y log.
- **Subida:** agregar manualmente `packages/Reda/RedaAlojamiento/resources/js/vistas/dashboard/perfilUsuario.js` y `packages/Reda/RedaAlojamiento/resources/lang/es.json` a las rutas existentes.
- **Verificación:** VS Code no informó errores en JS, SCSS ni JSON y `git diff --check` pasó. Pendiente compilar y probar selección, cámara, errores y subida en Vesta.

- **Fecha:** 10 de diciembre de 2026.
- **Tarea:** usar una imagen independiente para el encabezado de usuario en móvil, conservando la imagen anterior en tablet y escritorio.
- **Avance:** `packages/Reda/RedaAlojamiento/resources/sass/main.scss` selecciona `public/front/img/encabezado-fondo-dashboard-rumi-mobile.webp` por debajo de 768 px; actualizados el manual y el log. La lista de subida ya contiene los archivos modificados.
- **Verificación:** VS Code no informó errores en SCSS y `git diff --check` pasó. Pendiente compilar y comprobar ambas imágenes en Vesta y verificar la disponibilidad de la imagen móvil.

- **Fecha:** 10 de diciembre de 2026.
- **Tarea:** mostrar más zona izquierda de la imagen del encabezado compartido en móvil.
- **Avance:** `packages/Reda/RedaAlojamiento/resources/sass/main.scss` ajusta la posición móvil sin modificar escritorio; actualizados el manual y el log.
- **Verificación:** VS Code no informó errores en SCSS y `git diff --check` pasó. Pendiente agregar manualmente el SCSS y la documentación al manifiesto, compilar y comprobar visualmente en Vesta.

- **Fecha:** 10 de diciembre de 2026.
- **Tarea:** usar la imagen existente `public/front/img/encabezado-fondo-dashboard-rumi.webp` en el encabezado común del dashboard y las cuatro pantallas del perfil.
- **Avance:** `packages/Reda/RedaAlojamiento/resources/sass/main.scss` aplica la imagen con una transición clara y texto oscuro. Actualizados manual y log; no se modificaron los scripts de subida.
- **Verificación:** VS Code no informó errores de SCSS y `git diff --check` pasó. Pendiente agregar el SCSS al manifiesto sin retirar rutas anteriores, compilar y verificar las cinco páginas en Vesta en escritorio y móvil.

- **Fecha:** 9 de diciembre de 2026.
- **Tarea:** Revisar y asegurar la privacidad en el chat de solicitudes de información adicional, respuestas y adjuntos.
- **Respaldo:** `documentacion-torbian-2/BD/appvac_torbDev2-20261209-0642.sql`, generado internamente a las 05:42:01, contiene las tablas de solicitudes, destinatarios, respuestas y adjuntos, pero están vacías. Se necesita un respaldo actualizado con casos reales para verificar las relaciones y la privacidad.
- **Revisión preliminar:** Las solicitudes se crean por destinatario; las respuestas se consultan por autor y sus archivos se autorizan por separado. Actualmente las respuestas se muestran en el formulario y el historial, no como mensajes individuales en el chat. La revisión completa y cualquier cambio quedan pendientes.
- **Documentación:** Actualizados `LOG_DESARROLLO_REDA.md` y la lista de `subir_archivos_puntuales.sh`; ningún cambio en código de aplicación ni datos.
- **Respaldo posterior:** `documentacion-torbian-2/BD/appvac_torbDev2-20261209-1003.sql`, generación interna 09:03:13, contiene una solicitud, un destinatario y un adjunto de solicitud, pero ninguna respuesta ni adjunto de respuesta. El usuario confirmó que quiere las respuestas y adjuntos dentro del chat para el autor y el personal autorizado. Pedir respaldo posterior con una respuesta y su adjunto.
- **Respaldo vigente revisado:** `documentacion-torbian-2/BD/appvac_torbDev2-20261209-1023.sql`, generación interna 09:23:15. Hay dos solicitudes de una misma mediación, cada una con su mensaje para el mismo destinatario; la segunda tiene una respuesta de ese destinatario, un adjunto de solicitud y un adjunto de respuesta vinculado a ella. Los mensajes de solicitud tienen metadatos de administrador. No hay respuestas del otro participante; se cubrirá ese caso con pruebas específicas.
- **Implementación en curso:** `src/Services/EstadoSolicitudInformacionService.php` agrupa solicitudes, respuestas y adjuntos por destinatario; `resources/views/disputa/disputas/informacion_privada_chat.blade.php` renderiza los datos escapados; el controlador del chat administrativo y las tres vistas de chat incorporan ese contenido. Pendientes: reforzar filtros de mensajes, actualización tras responder, pruebas, documentación y revisión estática.
- **Avance:** Reforzados los filtros de consultas y lecturas del inbox y chat frontend con la tabla de destinatarios, independientemente de los metadatos; añadido refresco tras responder, traducciones y pruebas focalizadas en `tests/Feature/AdjuntosSolicitudInformacionTest.php`. Inventariada la vista nueva. Faltan validación estática, manual, log y manifiesto definitivo.
- **Estado final:** Implementación y documentación listas; sintaxis PHP, JavaScript y JSON comprobadas. Quedan pendientes subida, compilación y pruebas funcionales en Vesta, en especial solicitud dirigida a ambos, archivos, vencimiento y acceso directo por el otro usuario. No se requieren migraciones.
- **Precaución:** Los cambios previos de pagos manuales siguen sin confirmación de despliegue; consultar `LOG_DESARROLLO_REDA.md`.
