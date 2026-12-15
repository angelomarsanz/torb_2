# Registro previo de cambios en curso

- **Fecha:** 15 de diciembre de 2026.
- **Tarea:** Mostrar en el calendario de reservas las fechas bloqueadas por el anfitrión.
- **Respaldo:** `documentacion-torbian-2/BD/appvac_torbDev2-20261215-0636.sql`, generado internamente a las 05:36:25. Contiene dos reservas pendientes y nueve fechas no disponibles, tres futuras; esas tres coinciden con reservas activas. No hay un ejemplo futuro inequívocamente manual; se cubre con pruebas artificiales.
- **Avance:** `src/Http/Controllers/General/RedaBookingController.php` combina las noches de reservas con los días `Not available` de `property_dates`, sin modificar datos ni migraciones.
- **Pruebas y documentación:** `tests/Feature/DetalleReservaAnfitrionTest.php` incorpora casos de disponibilidad; actualizados `manual_tecnico_plugin_reda_alojamiento.md`, `LOG_DESARROLLO_REDA.md` y `subir_archivos_puntuales.sh`. Sintaxis PHP revisada; pendientes subida y pruebas funcionales en Vesta.
