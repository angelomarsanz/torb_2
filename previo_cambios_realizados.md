# Registro previo de cambios en curso

- **Fecha:** 14 de diciembre de 2026.
- **Tarea:** Bloquear en `/users/profile` los campos Nombres, Apellidos y Fecha de nacimiento cuando la identidad del usuario está verificada (manual o Didit). El administrador sigue pudiendo editarlos desde el panel.
- **Respaldo de BD:** `documentacion-torbian-2/BD/appvac_torbDev2-20261214-0943.sql` (del día). Verificados: usuarios 1, 2, 13, 36 y 37 (3 manual, 2 Didit); todos tienen `user_details.date_of_birth` (formato `Y-m-d` sin ceros). No se modifican datos.
- **Diseño:** el bloqueo real es en el servidor (middleware del plugin sobre `POST users/profile` que restituye los valores guardados, sin tocar `UserController`); la interfaz (`perfilUsuario.js`) solo bloquea los controles y avisa. La fecha solo se bloquea si ya existe una guardada.
- **Progreso:**
  - Hecho: `DatosIdentidadKyc.php` (servicio), `ProtegerDatosIdentidadKyc.php` (middleware), provider (alias + ruta POST users/profile), `config/kyc.php`, pie `main_footer.blade.php` (window.RedaDatosIdentidadBloqueados). Falta: JS, SCSS, es.json, pruebas, documentación.
  - Hecho: `perfilUsuario.js` (bloquearDatosIdentidad), `sass/main.scss` (campo bloqueado y aviso), `es.json` (+1). Falta: pruebas, documentación.
  - Hecho: pruebas (51 servidor + 28 interfaz, 3 roturas detectadas), lista_archivos_aplicacion.md, manual, LOG y subir_archivos_puntuales.sh. Falta compilar y revisar en Vesta.
