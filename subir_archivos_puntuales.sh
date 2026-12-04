#!/bin/bash

# --- CONFIGURACIÓN DE SUBIDA PUNTUAL ---
# Lista aquí las rutas de TODOS los archivos específicos que quieres subir.
# Pueden ser del proyecto original o de los módulos REDA.
# Para no subir archivos, escribir la palabra "Ninguno".
ARCHIVOS_PHP_PUNTUALES=(
    "packages/Reda/RedaAlojamiento/src/RedaAlojamientoServiceProvider.php"
    "packages/Reda/RedaAlojamiento/src/Services/ProcesadorTransferenciaPrivada.php"
    "packages/Reda/RedaAlojamiento/src/Services/ReinicioReservacionesService.php"
    "packages/Reda/RedaAlojamiento/src/Services/ReinicioMediacionesService.php"
    "packages/Reda/RedaAlojamiento/src/Http/Controllers/General/PasarelaPagoController.php"
    "packages/Reda/RedaAlojamiento/src/Http/Controllers/General/ComprobantePagoController.php"
    "tests/Feature/ComprobantesPrivadosTest.php"
    "tests/Feature/ReinicioReservacionesTest.php"
    "manual_tecnico_plugin_reda_alojamiento.md"
    "LOG_DESARROLLO_REDA.md"
    "previo_cambios_realizados.md"
    "subir_archivos_puntuales.sh"
    )