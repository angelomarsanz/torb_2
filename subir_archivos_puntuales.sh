#!/bin/bash

# --- CONFIGURACIÓN DE SUBIDA PUNTUAL ---
# Lista aquí las rutas de TODOS los archivos específicos que quieres subir.
# Pueden ser del proyecto original o de los módulos REDA.
# Para no subir archivos, escribir la palabra "Ninguno".
ARCHIVOS_PHP_PUNTUALES=(
    "packages/Reda/RedaAlojamiento/resources/js/general/menus/menuLateralUsuario.js"
    "packages/Reda/RedaAlojamiento/resources/js/general/navegacionUsuario.js"
    "packages/Reda/RedaAlojamiento/resources/js/vistas/dashboard/panelUsuario.js"
    "packages/Reda/RedaAlojamiento/resources/js/vistas/dashboard/perfilUsuario.js"
    "packages/Reda/RedaAlojamiento/resources/sass/main.scss"
    "packages/Reda/RedaAlojamiento/resources/views/general/main_footer.blade.php"
    "packages/Reda/RedaAlojamiento/resources/lang/es.json"
    "webpack.mix.js"
    "lista_archivos_aplicacion.md"
    "LOG_DESARROLLO_REDA.md"
    "manual_tecnico_plugin_reda_alojamiento.md"
    "previo_cambios_realizados.md"
    "subir_archivos_puntuales.sh"
    )