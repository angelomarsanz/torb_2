# Registro previo de cambios en curso

- **Fecha:** 7 de diciembre de 2026.
- **Tarea:** Corregir el fallo de carga de plantillas de solicitud en Vesta.
- **Respaldo:** `documentacion-torbian-2/BD/appvac_torbDev2-20261207-1552.sql`, generado internamente a las 14:51:46; vigente. La mediación 25 corresponde a la reserva 109, con agente asignado, alojamiento, fechas, participantes y desglose; existe una plantilla de solicitud con variables.
- **Diagnóstico:** El log de Vesta confirma que el controlador invoca `opcionesSolicitudInformacion()` sin la reserva, mientras el servicio exige un argumento. El código local ya pasa la reserva; el manifiesto anterior solo subió archivos del editor y no el controlador.
- **Precaución:** Los cambios previos de restauración de pagos siguen sin confirmación de despliegue; consultar `LOG_DESARROLLO_REDA.md` antes de desplegarlos.
- **Avance:** Preparados `packages/Reda/RedaAlojamiento/src/Http/Controllers/Disputa/InformacionAdicionalController.php` y `packages/Reda/RedaAlojamiento/src/Http/Controllers/Admin/Disputa/MensajeController.php` para subir las llamadas compatibles; únicamente se precisaron sus comentarios, ya que las llamadas locales eran correctas.
- **Cierre:** Actualizados `manual_tecnico_plugin_reda_alojamiento.md`, `LOG_DESARROLLO_REDA.md` y el manifiesto `subir_archivos_puntuales.sh`. Pendientes subida y prueba funcional en Vesta.
