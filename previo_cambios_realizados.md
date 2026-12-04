# Registro previo de cambios en curso

- **Fecha:** 4 de diciembre de 2026.
- **Tarea:** Separar el texto de confirmación de datos ficticios de la casilla de transferencia y pago móvil.
- **Alcance:** Ajuste de presentación; no se consultan ni modifican datos.
- **Contexto anterior:** La subida, compilación y prueba del aviso de Binance siguen pendientes de confirmación.
- **Avance:** `packages/Reda/RedaAlojamiento/resources/js/vistas/pago/frontend/pagos.js` organiza la casilla y su etiqueta en una fila flexible; conserva la asociación y validación existentes.
- **Documentación:** Actualizados `manual_tecnico_plugin_reda_alojamiento.md`, `LOG_DESARROLLO_REDA.md` y la lista de `subir_archivos_puntuales.sh`.
- **Validación:** Sintaxis JavaScript, script de subida, clases Bootstrap y formato del diff comprobados. Pendientes subida, compilación y comprobación visual en Vesta.
