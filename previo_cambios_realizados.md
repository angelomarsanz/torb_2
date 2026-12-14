# Registro previo de cambios en curso

- **Fecha:** 14 de diciembre de 2026.
- **Tarea:** Usar el nombre configurado del sitio en lugar del nombre anterior en textos visibles.
- **Avance:** inicio, WhatsApp, bienvenida móvil y consentimiento KYC usan `siteName()`; el cartel QR usa el logo configurado y los mensajes técnicos son genéricos. Comprobados nombres alternativos en navegador y traducciones JSON. No se modificaron datos almacenados; pendientes compilación y revisión del PDF, contenido y correos reales en Vesta. Lista de subida sin cambios.
- **Respaldo revisado:** «Sobre nosotros», título SEO del inicio y dos testimonios contienen el nombre anterior; las 68 plantillas de correo revisadas no lo contienen. «Sobre nosotros» admite `SITE_NAME`; se recomienda revisar los textos almacenados desde el panel antes de cambiarlos.

- **Fecha:** 14 de diciembre de 2026.
- **Tarea:** Adaptar al nuevo diseño el menú móvil de visitantes.
- **Avance:** JavaScript, estilos, traducción y manual actualizados; función y enlaces probados temporalmente en acceso sin sesión. Pendientes compilación y prueba del diseño final en Vesta; la lista de subida no se modificó.

- **Fecha:** 14 de diciembre de 2026.
- **Tarea:** Evitar la deformación del logo del encabezado en móvil.
- **Avance:** `main.scss` con `height: auto` y `object-fit: contain` en `.navbar-brand img`; log y manual actualizados. Pendiente compilar y probar en Vesta.

- **Fecha:** 14 de diciembre de 2026.
- **Tarea:** Bloquear en `/users/profile` los campos Nombres, Apellidos y Fecha de nacimiento cuando la identidad del usuario está verificada (manual o Didit). El administrador sigue pudiendo editarlos desde el panel.
- **Respaldo de BD:** `documentacion-torbian-2/BD/appvac_torbDev2-20261214-0943.sql` (del día). Verificados: usuarios 1, 2, 13, 36 y 37 (3 manual, 2 Didit); todos tienen `user_details.date_of_birth` (formato `Y-m-d` sin ceros). No se modifican datos.
- **Diseño:** el bloqueo real es en el servidor (middleware del plugin sobre `POST users/profile` que restituye los valores guardados, sin tocar `UserController`); la interfaz (`perfilUsuario.js`) solo bloquea los controles y avisa. La fecha solo se bloquea si ya existe una guardada.
- **Progreso:**
  - Hecho: `DatosIdentidadKyc.php` (servicio), `ProtegerDatosIdentidadKyc.php` (middleware), provider (alias + ruta POST users/profile), `config/kyc.php`, pie `main_footer.blade.php` (window.RedaDatosIdentidadBloqueados). Falta: JS, SCSS, es.json, pruebas, documentación.
  - Hecho: `perfilUsuario.js` (bloquearDatosIdentidad), `sass/main.scss` (campo bloqueado y aviso), `es.json` (+1). Falta: pruebas, documentación.
  - Hecho: pruebas (51 servidor + 28 interfaz, 3 roturas detectadas), lista_archivos_aplicacion.md, manual, LOG y subir_archivos_puntuales.sh. Falta compilar y revisar en Vesta.
