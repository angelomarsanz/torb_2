#!/bin/bash

# --- CONFIGURACIÓN DE SUBIDA PUNTUAL ---
# Lista aquí las rutas de TODOS los archivos específicos que quieres subir.
# Pueden ser del proyecto original o de los módulos REDA.
# Para no subir archivos, escribir la palabra "Ninguno".
ARCHIVOS_PHP_PUNTUALES=(
    "packages/Reda/RedaAlojamiento/database/migrations/2026_12_01_180000_crear_respuestas_informacion_mediacion.php"
    "packages/Reda/RedaAlojamiento/src/Models/Disputa/RespuestaInformacion.php"
    "packages/Reda/RedaAlojamiento/src/Http/Controllers/Disputa/InformacionAdicionalController.php"
    "packages/Reda/RedaAlojamiento/src/Services/ReinicioMediacionesService.php"
    "packages/Reda/RedaAlojamiento/routes/web.php"
    "packages/Reda/RedaAlojamiento/resources/js/general/selectorAdjuntosInformacion.js"
    "packages/Reda/RedaAlojamiento/resources/js/vistas/inbox/informacionAdicional.js"
    "packages/Reda/RedaAlojamiento/resources/js/admin/vistas/disputa/indexDisputas.js"
    "packages/Reda/RedaAlojamiento/resources/sass/main.scss"
    "packages/Reda/RedaAlojamiento/resources/sass/admin/main.scss"
    "packages/Reda/RedaAlojamiento/resources/lang/es.json"
    "packages/Reda/RedaAlojamiento/resources/views/users/messages.blade.php"
    "packages/Reda/RedaAlojamiento/resources/views/emails/informacion_mediacion.blade.php"
    "tests/Feature/AdjuntosSolicitudInformacionTest.php"
    "lista_archivos_aplicacion.md"
    "app/helpers.php"
    "LOG_DESARROLLO_REDA.md"
    "manual_tecnico_plugin_reda_alojamiento.md"
    "previo_cambios_realizados.md"
    "subir_archivos_puntuales.sh"
    )