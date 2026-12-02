# Registro previo de cambios en curso

## Error 500 en users/transaction-history

- **Fecha:** 1 de diciembre de 2026.
- **Tarea:** El log mostró `Class "App\Http\Controllers\TransactionDataTable" does not exist`.
- **Respaldo de BD:** no aplica.
- **Causa:** el commit `272819d` (16 sep) reescribió los `use` de `UserController.php` y eliminó `use App\DataTables\TransactionDataTable;`.
- **Progreso:**
  - Hecho: `app/Http/Controllers/UserController.php` (se restaura el `use`), `LOG_DESARROLLO_REDA.md`, `manual_tecnico_plugin_reda_alojamiento.md` y `subir_archivos_puntuales.sh`. `lista_archivos_aplicacion.md` ya registra este archivo.
