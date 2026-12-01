# Registro previo de cambios en curso

## Admin: las claves de Google se guardan en base64

- **Fecha:** 1 de diciembre de 2026.
- **Tarea:** Al guardar `admin/settings/api-informations` las claves de Google quedaban codificadas en base64 y el mapa fallaba con `InvalidKeyMapError`.
- **Respaldo de BD:** no aplica.
- **Progreso:**
  - Hecho: `resources/views/admin/api_credentials.blade.php` (se quitó `base64_encode` de los dos campos), `lista_archivos_aplicacion.md`, manual técnico y `LOG_DESARROLLO_REDA.md`.
  - Pendiente del usuario: subir la vista y guardar el formulario una vez para reescribir los ajustes de la base.
