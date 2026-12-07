# Registro previo de cambios en curso

- **Nueva tarea:** adaptar el dashboard a las referencias de escritorio y móvil, conservando las cifras y acciones existentes.
- **Avance:** `panelUsuario.js` reorganiza el panel; `navegacionUsuario.js` comparte la barra móvil con `perfilUsuario.js`; `main.scss` incorpora el diseño responsive. Actualizados traducciones, carga de scripts, webpack, manual y log. No se inventaron datos de reseñas ni un enlace de tutoriales.
- **Subida:** agregar manualmente al manifiesto `resources/js/general/navegacionUsuario.js`, `resources/js/vistas/dashboard/panelUsuario.js`, `resources/js/vistas/dashboard/perfilUsuario.js`, `resources/sass/main.scss`, `resources/views/general/main_footer.blade.php` y `resources/lang/es.json` del plugin, además de `webpack.mix.js`; los scripts de subida no se modificaron ni ejecutaron.
- **Verificación:** VS Code no informó errores en los archivos de aplicación; pendiente compilar y probar panel y perfil en Vesta.

- **Nueva tarea:** unificar el aspecto de las opciones activas del menú lateral de usuario.
- **Avance:** `main.scss` aplica borde, fondo, color y peso de texto comunes a las clases activas originales y del plugin, también en submenús; actualizado el manual técnico y el log.
- **Subida:** agregar manualmente `packages/Reda/RedaAlojamiento/resources/sass/main.scss` al manifiesto; no se modificaron ni ejecutaron los scripts de subida.
- **Verificación:** VS Code no informó errores en el SCSS y se revisaron las clases activas. Pendiente compilar y comparar las páginas y submenús activos en Vesta.

- **Nueva tarea:** unificar el estilo de los menús lateral y móvil en las páginas de la cuenta.
- **Avance:** `menuLateralUsuario.js` identifica los menús compartidos y resalta la página móvil actual; `main.scss` aplica la identidad visual del perfil al menú original y su modal. Actualizados el manual técnico y el log.
- **Subida:** el manifiesto ya incluye el SCSS y la documentación; debe agregarse manualmente `packages/Reda/RedaAlojamiento/resources/js/general/menus/menuLateralUsuario.js`. No se modificaron ni ejecutaron los scripts de subida.
- **Verificación:** VS Code no informó errores en JS ni SCSS; se revisaron los selectores. Pendiente compilar y revisar en Vesta menús, submenús, contadores y navegación con usuario autenticado y visitante.

- **Nueva tarea:** extender el encabezado y el estilo del perfil a Fotos, Verificación y Contraseña sin sustituir sus formularios.
- **Avance:** `perfilUsuario.js` comparte encabezado y barra móvil y prepara las secciones existentes; `main.scss` adapta tarjetas, campos, controles y ancho móvil. Actualizados el manual técnico y el log. El script de subida ya contiene los archivos necesarios y no se modificó.
- **Verificación:** VS Code no informó errores en JS ni SCSS. Pendiente compilar en Vesta y probar fotografía, KYC, contraseña y navegación en escritorio y móvil.

- **Nueva tarea:** convertir las pestañas compartidas del perfil en navegación horizontal móvil sin cambiar sus enlaces.
- **Avance:** `perfilUsuario.js` prepara las pestañas en las cuatro páginas y procura dejar visible la activa; `main.scss` aplica desplazamiento táctil, barra e indicación; `main_footer.blade.php` carga el script en las cuatro rutas y `es.json` aporta el texto. Actualizados el manual técnico y el log. El script de subida ya contiene los archivos necesarios y no se modificó.
- **Verificación:** VS Code no informó errores en JS, SCSS ni Blade; la clave nueva de traducción aparece una sola vez. Pendiente compilar en Vesta y comprobar las cuatro pantallas en móvil, sus enlaces y el desplazamiento con teclado.

- **Tarea en curso:** rediseño responsive del perfil de usuario en `torb_2`, con base visual reutilizable.
- **Color:** se utilizará `--primary-color` existente (`#1dbf73`); no se identificó una configuración dinámica en el administrador.
- **Avance:** `packages/Reda/RedaAlojamiento/resources/js/vistas/dashboard/perfilUsuario.js`, la base visual en `packages/Reda/RedaAlojamiento/resources/sass/main.scss`, los textos en `packages/Reda/RedaAlojamiento/resources/lang/es.json` y la entrada de `webpack.mix.js` fueron aceptados. Se añadió la carga exclusiva del perfil en `packages/Reda/RedaAlojamiento/resources/views/general/main_footer.blade.php`, pendiente de revisión.
- **Avance adicional:** `perfilUsuario.js` marca el contenedor existente y añade accesos móviles que reutilizan los enlaces y modal existentes; `main.scss` adapta únicamente el menú lateral del perfil, la barra móvil y los tres selectores de nacimiento. `es.json` incorpora los textos necesarios.
- **Documentación:** actualizados `manual_tecnico_plugin_reda_alojamiento.md`, `lista_archivos_aplicacion.md` y `LOG_DESARROLLO_REDA.md`; no se modificaron los scripts de subida.
- **Verificación:** sin errores reportados por VS Code en JS, SCSS, Blade o webpack; `es.json` presenta claves duplicadas preexistentes. Compilación y pruebas funcionales y visuales pendientes en Vesta.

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
