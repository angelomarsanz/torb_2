#!/bin/bash

# --- CONFIGURACIÓN DE SUBIDA PUNTUAL ---
# Lista aquí las rutas de TODOS los archivos específicos que quieres subir.
# Pueden ser del proyecto original o de los módulos REDA.
# Para no subir archivos, escribir la palabra "Ninguno".
ARCHIVOS_PHP_PUNTUALES=(
    "resources/views/property/single.blade.php"
    "public/css/style.css"
    "public/css/style.min.css"
    "packages/Reda/RedaAlojamiento/resources/js/vistas/frontend/propiedad_detalle.js"
    "packages/Reda/RedaAlojamiento/resources/js/chat-injection.js"
    "packages/Reda/RedaAlojamiento/resources/sass/main.scss"
    "lista_archivos_aplicacion.md"
    "LOG_DESARROLLO_REDA.md"
    "manual_tecnico_plugin_reda_alojamiento.md"
    "previo_cambios_realizados.md"
    "subir_archivos_puntuales.sh"
    )