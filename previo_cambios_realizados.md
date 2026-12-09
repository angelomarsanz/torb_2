# Registro previo de cambios en curso

- **Fecha:** 9 de diciembre de 2026.
- **Tarea:** Abrir imágenes y PDF del historial administrativo en el visor y conservar la posición al cerrarlo o usar Atrás.
- **Diagnóstico:** Los enlaces del historial abren otra pestaña; ya existe un visor con cierre y gestión del historial del navegador. Se reutilizará sin cambiar rutas ni consultas.
- **Precaución:** Los cambios previos del campo de solicitud y de pagos manuales no tienen confirmación de despliegue; consultar `LOG_DESARROLLO_REDA.md`.
- **Avance:** `packages/Reda/RedaAlojamiento/resources/js/admin/vistas/disputa/indexDisputas.js` conecta imágenes y PDF del historial al visor existente, conserva el foco y la posición y suspende el observador móvil mientras está abierto.
- **Documentación:** Actualizados `manual_tecnico_plugin_reda_alojamiento.md`, `LOG_DESARROLLO_REDA.md` y la lista de `subir_archivos_puntuales.sh`. Pendientes subida, compilación y pruebas en Vesta.
