# Registro previo de cambios en curso

## Textos de DataTables en español

- **Fecha:** 1 de diciembre de 2026.
- **Tarea:** Las tablas (p. ej. `users/transaction-history`) muestran los textos propios de DataTables en inglés ("Show entries", "Search", "Showing...", "No data available").
- **Respaldo de BD:** no aplica.
- **Análisis:** todas las tablas usan `dataTableOptions()` de `app/helpers.php`. El idioma por defecto es `es` (tabla `language`). Existe un cambio previo del usuario, sin confirmar, en `public/backend/plugins/DataTables-1.10.18/js/jquery.dataTables.js` (textos fijos en español para el admin); no se toca y se alinean los textos con los suyos ("entradas").
- **Progreso:**
  - Hecho: `app/helpers.php` (`language` en `dataTableOptions()` con `__()`), `packages/Reda/RedaAlojamiento/resources/lang/es.json` (+12 claves).
  - Hecho: `LOG_DESARROLLO_REDA.md`, manual técnico y `subir_archivos_puntuales.sh`.
