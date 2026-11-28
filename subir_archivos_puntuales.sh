#!/bin/bash

# --- CONFIGURACIÓN DE SUBIDA PUNTUAL ---
# Lista aquí las rutas de TODOS los archivos específicos que quieres subir.
# Pueden ser del proyecto original o de los módulos REDA.
# Para no subir archivos, escribir la palabra "Ninguno".
ARCHIVOS_PHP_PUNTUALES=(
    "packages/Reda/RedaAlojamiento/src/Services/ReinicioMediacionesService.php"
    "packages/Reda/RedaAlojamiento/src/Services/ReinicioReservacionesService.php"
    "packages/Reda/RedaAlojamiento/src/Http/Controllers/Admin/Disputa/ReinicioMediacionesController.php"
    "packages/Reda/RedaAlojamiento/routes/web.php"
    "packages/Reda/RedaAlojamiento/resources/views/admin/general/main_footer.blade.php"
    "packages/Reda/RedaAlojamiento/resources/views/admin/disputa/reinicio_mediaciones.blade.php"
    "packages/Reda/RedaAlojamiento/resources/js/admin/general/menus/menuLateralAdmin.js"
    "packages/Reda/RedaAlojamiento/resources/js/admin/vistas/disputa/reinicioMediaciones.js"
    "packages/Reda/RedaAlojamiento/resources/lang/es.json"
    "tests/Feature/ReinicioReservacionesTest.php"
    )