# Registro previo de cambios en curso

- **Fecha:** 7 de diciembre de 2026.
- **Tarea:** Insertar inmediatamente el dato seleccionado al final del texto de la plantilla, sin mostrarlo en el panel flotante.
- **Respaldo revisado:** `documentacion-torbian-2/BD/appvac_torbDev2-20261207-0529.sql`, generación interna 07-12-2026 04:29:23. `plantillas_textos` contiene marcadores en texto y HTML; mediación no sustituye variables automáticamente.
- **Criterio:** Preservar el contenido, el formato de almacenamiento y los controles existentes de arrastre y eliminación.
- **Avance:** `packages/Reda/RedaAlojamiento/resources/js/admin/vistas/plantillas/textos.js` inserta la selección al final y conserva mover/eliminar. Actualizados `resources/views/admin/plantillas/textos.blade.php`, `resources/sass/admin/main.scss` y `resources/lang/es.json` del plugin.
- **Control:** Actualizados `manual_tecnico_plugin_reda_alojamiento.md`, `LOG_DESARROLLO_REDA.md` y la lista de `subir_archivos_puntuales.sh`.
- **Estado:** Sintaxis JavaScript, JSON y formato revisados; pruebas y compilación exclusivamente en Vesta. No se ejecutó el script de subida ni se modificaron datos.
