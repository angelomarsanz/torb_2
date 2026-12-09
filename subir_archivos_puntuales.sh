#!/bin/bash

# --- CONFIGURACIÓN DE SUBIDA PUNTUAL ---
# Lista aquí las rutas de TODOS los archivos específicos que quieres subir.
# Pueden ser del proyecto original o de los módulos REDA.
# Para no subir archivos, escribir la palabra "Ninguno".
ARCHIVOS_PHP_PUNTUALES=(
    "LOG_DESARROLLO_REDA.md"
    "manual_tecnico_plugin_reda_alojamiento.md"
    "lista_archivos_aplicacion.md"
    "previo_cambios_realizados.md"
    "subir_archivos_puntuales.sh"
    "packages/Reda/RedaAlojamiento/src/Services/EstadoSolicitudInformacionService.php"
    "packages/Reda/RedaAlojamiento/src/Http/Controllers/Disputa/MensajeController.php"
    "packages/Reda/RedaAlojamiento/src/Http/Controllers/Admin/Disputa/MensajeController.php"
    "packages/Reda/RedaAlojamiento/src/Http/Controllers/General/RedaInboxController.php"
    "packages/Reda/RedaAlojamiento/resources/views/disputa/disputas/informacion_privada_chat.blade.php"
    "packages/Reda/RedaAlojamiento/resources/views/users/messages.blade.php"
    "packages/Reda/RedaAlojamiento/resources/js/admin/vistas/disputa/indexDisputas.js"
    "packages/Reda/RedaAlojamiento/resources/js/vistas/disputa/disputas/indexDisputas.js"
    "packages/Reda/RedaAlojamiento/resources/js/vistas/inbox/inbox.js"
    "packages/Reda/RedaAlojamiento/resources/js/vistas/inbox/informacionAdicional.js"
    "packages/Reda/RedaAlojamiento/resources/lang/es.json"
    "tests/Feature/AdjuntosSolicitudInformacionTest.php"
    )