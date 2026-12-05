#!/bin/bash

# --- CONFIGURACIÓN DE SUBIDA PUNTUAL ---
# Lista aquí las rutas de TODOS los archivos específicos que quieres subir.
# Pueden ser del proyecto original o de los módulos REDA.
# Para no subir archivos, escribir la palabra "Ninguno".
ARCHIVOS_PHP_PUNTUALES=(
    "resources/views/booking/my_bookings.blade.php"
    "packages/Reda/RedaAlojamiento/src/Http/Controllers/General/RedaBookingController.php"
    "packages/Reda/RedaAlojamiento/resources/js/reserve-injection.js"
    "packages/Reda/RedaAlojamiento/resources/js/vistas/frontend/propiedad_detalle.js"
    "packages/Reda/RedaAlojamiento/resources/js/vistas/frontend/verDetalleReservaModal.js"
    "packages/Reda/RedaAlojamiento/resources/views/general/main_footer.blade.php"
    "packages/Reda/RedaAlojamiento/resources/lang/es.json"
    "tests/Feature/DetalleReservaAnfitrionTest.php"
    "lista_archivos_aplicacion.md"
    "manual_tecnico_plugin_reda_alojamiento.md"
    "LOG_DESARROLLO_REDA.md"
    "previo_cambios_realizados.md"
    "subir_archivos_puntuales.sh"
    )