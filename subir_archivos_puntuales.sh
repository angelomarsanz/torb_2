#!/bin/bash

# --- CONFIGURACIÓN DE SUBIDA PUNTUAL ---
# Lista aquí las rutas de TODOS los archivos específicos que quieres subir.
# Pueden ser del proyecto original o de los módulos REDA.
# Para no subir archivos, escribir la palabra "Ninguno".
ARCHIVOS_PHP_PUNTUALES=(
    "packages/Reda/RedaAlojamiento/routes/web.php"
    "packages/Reda/RedaAlojamiento/src/Http/Controllers/General/RedaBookingController.php"
    "packages/Reda/RedaAlojamiento/resources/views/general/main_footer.blade.php"
    "packages/Reda/RedaAlojamiento/resources/js/vistas/dashboard/alojamientosUsuario.js"
    "packages/Reda/RedaAlojamiento/resources/sass/main.scss"
    "packages/Reda/RedaAlojamiento/resources/lang/es.json"
    "tests/Feature/DetalleReservaAnfitrionTest.php"
    "manual_tecnico_plugin_reda_alojamiento.md"
    "LOG_DESARROLLO_REDA.md"
    "packages/Reda/RedaAlojamiento/resources/js/vistas/dashboard/panelUsuario.js"
    )