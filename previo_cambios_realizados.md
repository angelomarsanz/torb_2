# Registro previo de cambios en curso

- **Fecha:** 5 de diciembre de 2026.
- **Tarea:** Ocultar «Reservar» en propiedades propias y mostrar el huésped en «Ver reserva» para el anfitrión.
- **Respaldo:** `documentacion-torbian-2/BD/appvac_torbDev2-20261205-1828.sql`; vigente, pendiente de inspección de tablas y relaciones.
- **Estado:** Análisis inicial; no se han modificado archivos de aplicación.
- **Datos revisados:** respaldo del 5 de diciembre, generación interna 17:28:03; dos reservas pendientes sin propietarios ni huéspedes huérfanos, sin reservas propias ni eliminadas. Se conserva la selección individual por ID aunque pueda haber varias reservas por propiedad.
- **Avance:** `RedaBookingController.php` entrega propiedades propias y restringe los detalles del anfitrión a su reserva exacta. La vista original `resources/views/booking/my_bookings.blade.php` agrega únicamente los identificadores de la fila; se registró en `lista_archivos_aplicacion.md`. `resources/views/general/main_footer.blade.php` expone si la propiedad individual pertenece al usuario.
- **Interfaz:** `resources/js/reserve-injection.js` evita reservar propiedades propias y muestra la reserva de cada fila al anfitrión. `resources/js/vistas/frontend/propiedad_detalle.js` oculta el botón flotante en propiedades propias; `verDetalleReservaModal.js` solicita la reserva exacta e incorpora el nombre del huésped.
- **Pruebas:** `tests/Feature/DetalleReservaAnfitrionTest.php` cubre reserva exacta, autorización, consulta del huésped y propiedades propias; añadido al inventario. Pendiente ejecución en Vesta.
- **Error:** `resources/lang/es.json` añade el aviso cuando no se pueden verificar propiedades; no se muestran botones de reserva sin esa verificación.
- **Documentación y despliegue:** actualizados `manual_tecnico_plugin_reda_alojamiento.md`, `LOG_DESARROLLO_REDA.md`, `lista_archivos_aplicacion.md` y la lista de `subir_archivos_puntuales.sh`.
- **Validación:** sintaxis PHP y JavaScript, JSON, rutas del manifiesto y formato del diff comprobados; pruebas funcionales y compilación pendientes en Vesta.
