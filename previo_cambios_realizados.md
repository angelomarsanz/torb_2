# Registro previo de cambios en curso

- **Fecha:** 9 de diciembre de 2026.
- **Tarea:** Mantener la posición del historial de mediación del anfitrión o huésped al cerrar el visor o usar Atrás.
- **Confirmación:** El usuario comprobó que el cambio del visor administrativo funciona.
- **Precaución:** Los cambios previos de pagos manuales siguen sin confirmación de despliegue; consultar `LOG_DESARROLLO_REDA.md`.
- **Avance:** `packages/Reda/RedaAlojamiento/resources/js/vistas/disputa/disputas/indexDisputas.js` cierra el visor con Atrás, restaura desplazamientos y foco, y suspende el observador móvil mientras está abierto.
- **Documentación:** Actualizados `manual_tecnico_plugin_reda_alojamiento.md`, `LOG_DESARROLLO_REDA.md` y `subir_archivos_puntuales.sh`; pendientes subida, compilación y pruebas en Vesta.
