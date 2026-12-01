# Registro previo de cambios en curso

## Búsqueda del home: el mapa no se posiciona en la ubicación buscada

- **Fecha:** 1 de diciembre de 2026.
- **Tarea:** Corregir el sistema principal (no el plugin Reda): al buscar un alojamiento desde el home (p. ej. "Chichiriviche, Falcón, Venezuela") el mapa de `search` no se centra en la ubicación y no aparecen propiedades.
- **Respaldo de BD:** no aplica, no se consultan ni modifican datos.
- **Análisis:** `SearchController::index()` geocodifica en el servidor con `GOOGLE_MAP_KEY`; si falla (clave con restricción de referente, texto con acento sin codificar) lanza lat/long = 0 y el mapa queda en (0,0). Los `.min.js` de `public/js` se versionan ya minificados (no los genera webpack).
- **Plan:** `SearchController` (codificar la dirección y registrar el motivo del fallo), `public/js/map-search.js` y `map-search.min.js` (si el servidor no dio coordenadas, geocodificar en el navegador y centrar el mapa antes de pedir las propiedades).
- **Progreso:**
  - Hecho: `app/Http/Controllers/SearchController.php` (urlencode de la dirección y Log::warning si la geocodificación falla).
  - Hecho: `public/js/map-search.js` y `map-search.min.js` (geocodificación en el navegador y centrado del mapa antes de pedir propiedades).
  - Hecho: lista_archivos_aplicacion.md, manual técnico, LOG_DESARROLLO_REDA.md y lista de subir_archivos_puntuales.sh (3 rutas). Pruebas con Maps simulado: 4 casos x 2 archivos OK. Tarea terminada; falta subir y probar en Vesta.
