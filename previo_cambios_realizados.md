# Registro previo de cambios en curso

- **Fecha:** 9 de diciembre de 2026.
- **Tarea:** Igualar el tamaño de los enlaces de archivos al texto del historial y evitar desbordamientos de nombres largos.
- **Confirmación:** El usuario comprobó que la fuente de 1,7 rem resultó demasiado grande y algunos nombres se desbordaron.
- **Precaución:** Los cambios previos de pagos manuales siguen sin confirmación de despliegue; consultar `LOG_DESARROLLO_REDA.md`.
- **Avance:** `packages/Reda/RedaAlojamiento/resources/sass/main.scss` hace que los enlaces hereden el tamaño del texto del historial y que los nombres largos se dividan en líneas sin truncarse. Actualizados `manual_tecnico_plugin_reda_alojamiento.md` y `LOG_DESARROLLO_REDA.md`; el manifiesto ya contiene las rutas correspondientes. Pendientes subida, compilación y prueba visual en Vesta.
