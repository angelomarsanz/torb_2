#!/bin/bash

# --- CONFIGURACIÓN DE SUBIDA PUNTUAL ---
# Lista aquí las rutas de TODOS los archivos específicos que quieres subir.
# Pueden ser del proyecto original o de los módulos REDA.
# Para no subir archivos, escribir la palabra "Ninguno".
ARCHIVOS_PHP_PUNTUALES=(
    "packages/Reda/RedaAlojamiento/config/kyc.php"
    "packages/Reda/RedaAlojamiento/config/reda-alojamiento.php"
    "packages/Reda/RedaAlojamiento/src/RedaAlojamientoServiceProvider.php"
    "packages/Reda/RedaAlojamiento/src/Http/Controllers/General/RedaPaymentController.php"
    "packages/Reda/RedaAlojamiento/src/Http/Controllers/General/PasarelaPagoController.php"
    "packages/Reda/RedaAlojamiento/src/Services/PlantillasTextoService.php"
    "packages/Reda/RedaAlojamiento/resources/views/general/main_head.blade.php"
    "packages/Reda/RedaAlojamiento/resources/views/general/main_footer.blade.php"
    "packages/Reda/RedaAlojamiento/resources/views/admin/general/main_footer.blade.php"
    "packages/Reda/RedaAlojamiento/resources/js/vistas/pago/frontend/pagos.js"
    "packages/Reda/RedaAlojamiento/resources/js/admin/general/main.js"
    "packages/Reda/RedaAlojamiento/resources/js/admin/vistas/reservaciones/detalleReserva.js"
    "packages/Reda/RedaAlojamiento/resources/lang/es.json"
    "tests/Feature/PagosDemostracionTest.php"
    "manual_tecnico_plugin_reda_alojamiento.md"
    "lista_archivos_aplicacion.md"
    "LOG_DESARROLLO_REDA.md"
    "previo_cambios_realizados.md"
    "subir_archivos_puntuales.sh"
    )