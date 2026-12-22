#!/bin/bash

# --- CONFIGURACIÓN DE SUBIDA PUNTUAL ---
# Lista aquí las rutas de TODOS los archivos específicos que quieres subir.
# Pueden ser del proyecto original o de los módulos REDA.
# Para no subir archivos, escribir la palabra "Ninguno".
ARCHIVOS_PHP_PUNTUALES=(
    "packages/Reda/RedaAlojamiento/src/Services/PerfilClienteAdmin.php"
    "packages/Reda/RedaAlojamiento/src/Http/Middleware/GuardarPerfilClienteAdmin.php"
    "packages/Reda/RedaAlojamiento/src/RedaAlojamientoServiceProvider.php"
    "packages/Reda/RedaAlojamiento/resources/views/admin/general/main_footer.blade.php"
    "packages/Reda/RedaAlojamiento/resources/js/admin/vistas/cliente/camposPerfilCliente.js"
    "packages/Reda/RedaAlojamiento/resources/lang/es.json"
    "webpack.mix.js"
    "lista_archivos_aplicacion.md"
    "LOG_DESARROLLO_REDA.md"
    "manual_tecnico_plugin_reda_alojamiento.md"
    "previo_cambios_realizados.md"
    "subir_archivos_puntuales.sh"
    )