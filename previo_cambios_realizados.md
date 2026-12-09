# Registro previo de cambios en curso

- **Fecha:** 9 de diciembre de 2026.
- **Tarea:** Corregir el ajuste automático y permitir ampliar manualmente el campo de solicitud.
- **Diagnóstico:** `public/backend/dist/css/custom.css` aplica `height: auto !important` a `.form-control`, lo que puede anular la altura calculada y el cambio manual. La vista carga el JavaScript compilado, cuya actualización en Vesta no está confirmada.
- **Precaución:** Los cambios previos de pagos manuales siguen sin confirmación de despliegue; consultar `LOG_DESARROLLO_REDA.md`.
- **Avance:** `packages/Reda/RedaAlojamiento/resources/js/admin/vistas/disputa/indexDisputas.js` usa una clase específica y ajusta la altura al seleccionar una plantilla, sin sobrescribir una ampliación manual al escribir. `packages/Reda/RedaAlojamiento/resources/sass/admin/main.scss` conserva la apariencia y permite redimensionar verticalmente.
- **Documentación:** Actualizados `manual_tecnico_plugin_reda_alojamiento.md`, `LOG_DESARROLLO_REDA.md` y `subir_archivos_puntuales.sh`; pendiente subir, compilar y probar en Vesta.
