#!/bin/bash

# --- CONFIGURACIÓN DE SUBIDA PUNTUAL ---
# Lista aquí las rutas de TODOS los archivos específicos que quieres subir.
# Pueden ser del proyecto original o de los módulos REDA.
# Para no subir archivos, escribir la palabra "Ninguno".
ARCHIVOS_PHP_PUNTUALES=(
    "packages/Reda/RedaAlojamiento/resources/js/general/menus/menuLateralUsuario.js"
    "packages/Reda/RedaAlojamiento/resources/lang/es.json"
    "packages/Reda/RedaAlojamiento/resources/sass/main.scss"
    "packages/Reda/RedaAlojamiento/resources/js/admin/general/soporte_tecnico/showSoporteTecnico.js"
    "packages/Reda/RedaAlojamiento/resources/js/admin/vistas/disputa/configuracionDisputas.js"
    "packages/Reda/RedaAlojamiento/resources/js/admin/vistas/disputa/indexDisputas.js"
    "packages/Reda/RedaAlojamiento/resources/js/admin/vistas/experiencia/configuracionPlanes.js"
    "packages/Reda/RedaAlojamiento/resources/js/admin/vistas/experiencia/opcionesTipoDeNegocios.js"
    "packages/Reda/RedaAlojamiento/resources/js/admin/vistas/kyc/peticionAdminKyc.js"
    "packages/Reda/RedaAlojamiento/resources/js/general/ajax/obtenerConteoNoLeidos.js"
    "packages/Reda/RedaAlojamiento/resources/js/general/iniciarChat.js"
    "packages/Reda/RedaAlojamiento/resources/js/general/mensajes.js"
    "packages/Reda/RedaAlojamiento/resources/js/general/utilidades/listadoInfinito.js"
    "packages/Reda/RedaAlojamiento/resources/js/vistas/experiencia/detalleCalificaciones.js"
    "packages/Reda/RedaAlojamiento/resources/js/vistas/experiencia/eliminarExperiencia.js"
    "packages/Reda/RedaAlojamiento/resources/js/vistas/experiencia/formularioDePasosExperiencias.js"
    "packages/Reda/RedaAlojamiento/resources/js/vistas/experiencia/frontend/calificacionExperienciaFrontend.js"
    "packages/Reda/RedaAlojamiento/resources/js/vistas/experiencia/frontend/listadoExperiencias.js"
    "packages/Reda/RedaAlojamiento/resources/js/vistas/experiencia/frontend/listadoProductosServicios.js"
    "packages/Reda/RedaAlojamiento/resources/js/vistas/experiencia/frontend/toggleFavoritoComercio.js"
    "packages/Reda/RedaAlojamiento/resources/js/vistas/experiencia/listadoCalificaciones.js"
    "packages/Reda/RedaAlojamiento/resources/js/vistas/frontend/kyc/formularioManualKyc.js"
    "packages/Reda/RedaAlojamiento/resources/js/vistas/frontend/kyc/peticionUsuarioKyc.js"
    "packages/Reda/RedaAlojamiento/resources/lang/es/messages.php"
    "packages/Reda/RedaAlojamiento/resources/views/experiencia/experiencias/cartel_calificacion_pdf.blade.php"
    "packages/Reda/RedaAlojamiento/resources/views/experiencia/experiencias/frontend/listado_productos_servicios.blade.php"
    "packages/Reda/RedaAlojamiento/resources/views/general/main_footer.blade.php"
    "resources/lang/es.json"
    "resources/views/home/home.blade.php"
    )