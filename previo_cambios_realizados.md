# Registro previo de cambios en curso

- **Fecha:** 1 de diciembre de 2026.
- **Tarea:** Respuestas privadas a solicitudes de información adicional, con texto o archivos, selección acumulativa e historial para el personal.
- **Respaldo:** `documentacion-torbian-2/BD/appvac_torbDev2-20261201-1707.sql`, vigente el día de inicio.
- **Decisiones:** Se acepta texto, archivos o ambos; la respuesta es privada entre el remitente y el personal autorizado; el personal verá solicitudes y respuestas con fechas.
- **Avance:** Migración y modelo de respuestas privados; controlador guarda texto o archivos por transacción y vincula archivos; reinicio y correo actualizados. La migración no se ha ejecutado y no se han modificado datos.
- **Archivos:** `database/migrations/2026_12_01_180000_crear_respuestas_informacion_mediacion.php`, `src/Models/Disputa/RespuestaInformacion.php`, `src/Http/Controllers/Disputa/InformacionAdicionalController.php`, `src/Services/ReinicioMediacionesService.php`, `resources/views/emails/informacion_mediacion.blade.php`, todos en `packages/Reda/RedaAlojamiento/`.
- **Interfaz:** Selector compartido de adjuntos en `resources/js/general/selectorAdjuntosInformacion.js`, formulario del inbox y selector administrativo actualizados; ruta y modal administrativo de historial paginado añadidos; `resources/views/users/messages.blade.php` actualizada.
- **Interfaz complementaria:** Se añadieron estilos adaptables, traducciones y consulta paginada de respuestas propias; el historial de personal conserva acceso a solicitudes y adjuntos.
- **Pruebas:** `tests/Feature/AdjuntosSolicitudInformacionTest.php` incorpora casos de texto y archivos, privacidad, vencimiento, paginación y reversión. Pendiente ejecución en Vesta.
- **Documentación:** `manual_tecnico_plugin_reda_alojamiento.md`, `LOG_DESARROLLO_REDA.md` y `lista_archivos_aplicacion.md` actualizados; lista de subida sincronizada para esta tarea.
- **Estado:** Sintaxis estática revisada; subida, migración, compilación y pruebas funcionales pendientes en Vesta. No se modificaron datos.
