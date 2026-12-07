# Registro previo de cambios en curso

- **Fecha:** 6 de diciembre de 2026.
- **Tarea:** Adaptar a `torb_2` el rediseño de la ficha de propiedad (`properties/{slug}`) hecho en `dev-app`, sin romper el modal de reserva del plugin.
- **Respaldo de BD:** no aplica (solo vista, CSS y JS).
- **Análisis:** `dev-app/resources/views/property/single.blade.php` (938 líneas) reemplaza al original de `torb_2` (1952, con bloques de escritorio y móvil duplicados). El CSS está en `dev-app/public/css/style.css` líneas 1244–1830 (apartado «SINGLE PROPERTY REDESIGN»). El plugin (`propiedad_detalle.js`) mueve `#booking_form` al modal `#modalReservar` y depende de `#booking-price`, `#booking-banner .row > .text-white`, `#daterange-btn` y de que `#number_of_guests` esté dentro de un `.row`; `chat-injection.js` depende de `h2` «About the Host» dentro de `.mt-5`.
- **Plan:** (1) vista nueva con el sidebar compatible con el plugin y el botón Guardar fuera de la tarjeta lateral; (2) CSS del rediseño en `style.css` y `style.min.css`; (3) ajustar `propiedad_detalle.js`, `chat-injection.js` y `sass/main.scss` para los selectores nuevos; (4) documentación y lista de subida.
- **Progreso:**
  - Hecho: `resources/views/property/single.blade.php` (vista de dev-app; sidebar con #booking-price/#booking-banner; Guardar en el título).
  - Hecho: `propiedad_detalle.js` (selectores .sp-booking-card/.sp-price-amount/.sp-field-row con respaldo a los antiguos).
  - Hecho: `chat-injection.js` (sección .sp-full-section sin reubicar) y botón CTA en la tarjeta lateral en `propiedad_detalle.js`.
  - Hecho: `sass/main.scss` (resumen en .sp-booking-card, CTA, ocultar flotante en escritorio, botón de chat en .sp-host-card).
  - Hecho: CSS style.css/style.min.css; pruebas (Blade real renderizado, SCSS/JS compilan, 38 jsdom + 6 compatibilidad); documentación y lista de subida. Falta compilar y revisar en Vesta.
