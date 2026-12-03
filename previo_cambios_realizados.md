# Registro previo de cambios en curso

- **Fecha:** 2 de diciembre de 2026.
- **Tarea:** Añadir al chat del modal de mediaciones la respuesta y ampliación de solicitudes de información.
- **Respaldo:** `documentacion-torbian-2/BD/appvac_torbDev2-20261202-0902.sql`, vigente el 2 de diciembre. La solicitud 5 está vinculada al mensaje 330 y a su destinatario; no hay respuestas registradas.
- **Avance:** Se extrajo el estado compartido a `src/Services/EstadoSolicitudInformacionService.php`; lo utilizan `src/Http/Controllers/General/RedaInboxController.php` y `src/Http/Controllers/Disputa/MensajeController.php`. Se actualizan `tests/Feature/AdjuntosSolicitudInformacionTest.php` y `lista_archivos_aplicacion.md`. No se modifican datos.
- **Interfaz:** `resources/js/vistas/disputa/disputas/indexDisputas.js` incorpora el botón al chat; `resources/js/vistas/inbox/informacionAdicional.js` reutiliza el formulario y restaura el chat al cerrarlo.
- **Documentación:** `manual_tecnico_plugin_reda_alojamiento.md`, `LOG_DESARROLLO_REDA.md` y la lista de `subir_archivos_puntuales.sh` actualizados. La prueba focalizada quedó añadida; las pruebas funcionales y compilación quedan pendientes en Vesta.
