# Registro previo de cambios en curso

- **Fecha:** 30 de noviembre de 2026.
- **Tarea:** Corregir el error 500 al enviar solicitudes de información con adjuntos.
- **Evidencia:** El registro de Vesta indica que Laravel no reconoce `validateProhibitedWith` durante la validación. El fallo ocurre antes de iniciar la transacción.
- **Respaldo:** Se conserva el análisis del respaldo vigente `documentacion-torbian-2/BD/appvac_torbDev2-20261130-1730.sql`, documentado en el registro anterior.
- **Código:** `InformacionAdicionalController.php` usa `prohibits:archivos` en el campo anterior para impedir la combinación de ambos formatos con una regla existente de Laravel.
- **Documentación y subida:** Actualizados `manual_tecnico_plugin_reda_alojamiento.md`, `LOG_DESARROLLO_REDA.md` y la lista de `subir_archivos_puntuales.sh`.
- **Estado:** Revisión estática de la regla completada; validación funcional pendiente en Vesta. No se modificaron datos.
