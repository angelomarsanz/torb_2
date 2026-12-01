# Registro previo de cambios en curso

## Adaptación del rediseño del home (desde dev-app)

- **Fecha:** 1 de diciembre de 2026.
- **Tarea:** Llevar a `torb_2` el rediseño del home hecho en `dev-app`: cards, bordes suaves de la imagen del hero y del formulario del hero.
- **Respaldo de BD:** no aplica.
- **Análisis:** `torb_2` tenía `home.blade.php` y `style.css` originales (sin cambios del colega). `dev-app/public/css/style.css` está reformateado: líneas 1–1243 son el rediseño global/home (marcas `REDESIGN`) y 1244–2088 el rediseño de la ficha de propiedad y de la búsqueda (fuera de alcance). `style.min.css` se versiona ya minificado.
- **Plan:** `resources/views/home/home.blade.php` (desde dev-app), `public/css/style.css` (líneas 1–1243 de dev-app) y `public/css/style.min.css` (minificado de ese CSS).
- **Progreso:**
  - Hecho: `resources/views/home/home.blade.php` y `public/css/style.css` (líneas 1–1243 de dev-app). Falta: style.min.css, documentación y lista de subida.
  - Hecho: `style.min.css` (clean-css), lista_archivos_aplicacion.md, manual, LOG y subir_archivos_puntuales.sh. Tarea terminada; falta subir y revisar en Vesta.
