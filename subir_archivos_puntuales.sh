#!/bin/bash

# --- CONFIGURACIÓN DE SUBIDA PUNTUAL ---
# Lista aquí las rutas de TODOS los archivos específicos que quieres subir.
# Pueden ser del proyecto original o de los módulos REDA.
# Para no subir archivos, escribir la palabra "Ninguno".
ARCHIVOS_PHP_PUNTUALES=(
    "packages/Reda/RedaAlojamiento/resources/views/admin/plantillas/textos.blade.php"
    "packages/Reda/RedaAlojamiento/resources/js/admin/vistas/plantillas/textos.js"
    "packages/Reda/RedaAlojamiento/resources/sass/admin/main.scss"
    "packages/Reda/RedaAlojamiento/resources/lang/es.json"
    "LOG_DESARROLLO_REDA.md"
    "manual_tecnico_plugin_reda_alojamiento.md"
    "previo_cambios_realizados.md"
    "subir_archivos_puntuales.sh"
    )