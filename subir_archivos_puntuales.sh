#!/bin/bash

# --- CONFIGURACIÓN DE SUBIDA PUNTUAL ---
# Lista aquí las rutas de TODOS los archivos específicos que quieres subir.
# Pueden ser del proyecto original o de los módulos REDA.
# Para no subir archivos, escribir la palabra "Ninguno".
ARCHIVOS_PHP_PUNTUALES=(
    "packages/Reda/RedaAlojamiento/resources/sass/main.scss"
    "LOG_DESARROLLO_REDA.md"
    "manual_tecnico_plugin_reda_alojamiento.md"
    "previo_cambios_realizados.md"
    "subir_archivos_puntuales.sh"
    "packages/Reda/RedaAlojamiento/src/Http/Controllers/General/RedaBookingController.php"
    "packages/Reda/RedaAlojamiento/resources/js/vistas/frontend/verDetalleReservaModal.js"
    "packages/Reda/RedaAlojamiento/resources/lang/es.json"
    "tests/Feature/DetalleReservaAnfitrionTest.php"
    "packages/Reda/RedaAlojamiento/resources/js/vistas/dashboard/perfilUsuario.js"
    )