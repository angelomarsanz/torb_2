#!/bin/bash

# --- CONFIGURACIÓN DE SUBIDA PUNTUAL ---
# Lista aquí las rutas de TODOS los archivos específicos que quieres subir.
# Pueden ser del proyecto original o de los módulos REDA.
# Para no subir archivos, escribir la palabra "Ninguno".
ARCHIVOS_PHP_PUNTUALES=(
    "packages/Reda/RedaAlojamiento/resources/js/vistas/disputa/disputas/indexDisputas.js"
    "packages/Reda/RedaAlojamiento/resources/js/vistas/experiencia/interfazCalificacionesNegocio.js"
    "packages/Reda/RedaAlojamiento/resources/js/general/navegacionUsuario.js"
    "packages/Reda/RedaAlojamiento/resources/js/vistas/dashboard/alojamientosUsuario.js"
    "packages/Reda/RedaAlojamiento/resources/js/vistas/dashboard/favoritosUsuario.js"
    "packages/Reda/RedaAlojamiento/resources/js/vistas/dashboard/resenasUsuario.js"
    "packages/Reda/RedaAlojamiento/resources/js/vistas/dashboard/publicacionAlojamiento.js"
    "packages/Reda/RedaAlojamiento/resources/js/vistas/dashboard/reservacionesUsuario.js"
    "packages/Reda/RedaAlojamiento/resources/js/vistas/dashboard/viajesUsuario.js"
    "packages/Reda/RedaAlojamiento/resources/js/vistas/experiencia/indexExperiencias.js"
    "packages/Reda/RedaAlojamiento/resources/js/vistas/experiencia/formularioDePasosExperiencias.js"
    "packages/Reda/RedaAlojamiento/resources/js/vistas/experiencia/interfazPasosNegocio.js"
    "packages/Reda/RedaAlojamiento/resources/views/general/main_footer.blade.php"
    "packages/Reda/RedaAlojamiento/resources/js/vistas/inbox/inbox.js"
    "packages/Reda/RedaAlojamiento/resources/views/users/inbox.blade.php"
    "packages/Reda/RedaAlojamiento/resources/views/users/messages.blade.php"
    "packages/Reda/RedaAlojamiento/resources/sass/main.scss"
    "packages/Reda/RedaAlojamiento/resources/lang/es.json"
    "LOG_DESARROLLO_REDA.md"
    "manual_tecnico_plugin_reda_alojamiento.md"
    "previo_cambios_realizados.md"
    "lista_archivos_aplicacion.md"
    "webpack.mix.js"
    "subir_archivos_puntuales.sh"
    )