# Registro previo de cambios en curso

- **Fecha:** 6 de diciembre de 2026.
- **Tarea:** En el formulario manual del KYC la casilla de aceptación se montaba sobre la primera palabra del texto; rediseñarla.
- **Respaldo de BD:** no aplica.
- **Causa:** el contenedor `.form-check` de Bootstrap 4 usa `padding-left` y la casilla absoluta con margen negativo; el CSS global del rediseño altera esa base y la casilla quedaba encima del texto.
- **Avance:** `formularioManualKyc.js` (se quita `form-check`) y `sass/main.scss` (`.reda-kyc-consentimiento` como tarjeta flex con casilla propia). SCSS compila y el JS es válido.
- **Documentación:** manual técnico, log y `subir_archivos_puntuales.sh` actualizados. Falta compilar y revisar en Vesta.
- **Corrección:** la casilla no quedaba marcada por la regla global `input[type=checkbox]` con `!important` de `style.css`; `sass/main.scss` usa `!important` en la casilla del KYC. SCSS compila. Falta compilar y revisar en Vesta.
