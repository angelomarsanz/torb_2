# Registro previo de cambios en curso

## Fusión de reinicio y KYC

- **Fecha:** 28 de noviembre de 2026.
- **Tarea:** Resolver la fusión de los trabajos de reinicio de reservaciones y eliminación de verificaciones KYC, conservando ambas versiones.
- **Resolución:** Se mantienen los dos registros de trabajo a continuación, las entradas correspondientes del log y las rutas de ambos despliegues pendientes en `subir_archivos_puntuales.sh`.
- **Archivos intervenidos:** `previo_cambios_realizados.md`, `LOG_DESARROLLO_REDA.md` y la lista de `subir_archivos_puntuales.sh`. Git fusionó automáticamente el resto de los archivos.

## Reinicio de reservaciones y mediaciones

- **Fecha:** 28 de noviembre de 2026.
- **Tarea:** Añadir en Pruebas Aplicación el reinicio de reservaciones y mediaciones, incluidos datos y archivos relacionados.
- **Respaldo:** `documentacion-torbian-2/BD/appvac_torbDev2-20261128-1527.sql`, vigente según su nombre; cabecera de generación 14:27:04. Contiene 86 filas en `bookings` (incluidas 19 con estado vacío), 384 fechas de propiedad, 289 mensajes relacionados con reservas, dos pagos futuros y 37 billeteras. La tabla de fechas no identifica la reserva ni permite asumir que todos los bloqueos son automáticos.
- **Análisis:** `ReinicioMediacionesService` conserva bloqueos de concurrencia, confirmación y cola durable de adjuntos, además de permitir elegir cuentas por reactivar. `bookings` también representa consultas; retiros, billeteras, reseñas y mensajes requieren definir el alcance del borrado.
- **Alcance confirmado:** Eliminar consultas y sus conversaciones; liberar también bloqueos manuales y externos; reiniciar todos los saldos y retiros de prueba; eliminar reseñas vinculadas. Los pagos externos y correos no se pueden revertir; los calendarios externos pueden volver a bloquear fechas.
- **Alcance adicional confirmado:** Solo alojamientos; se conservan las reservaciones de negocios.
- **Código en curso:** `src/Services/ReinicioMediacionesService.php` admite una operación adicional en su transacción y encola comprobantes con rutas verificadas. Nuevo `src/Services/ReinicioReservacionesService.php` prepara el borrado y la cola; `src/Http/Controllers/Admin/Disputa/ReinicioMediacionesController.php` comparte la autorización y agrega la variante conjunta. `routes/web.php`, `resources/views/admin/general/main_footer.blade.php`, `resources/views/admin/disputa/reinicio_mediaciones.blade.php`, `resources/js/admin/general/menus/menuLateralAdmin.js`, `resources/js/admin/vistas/disputa/reinicioMediaciones.js` y `resources/lang/es.json` conectan menú, confirmación y textos.
- **Comprobaciones:** Se agregó `tests/Feature/ReinicioReservacionesTest.php` para SQLite en memoria; no se ha ejecutado. Revisadas las rutas de archivos, el esquema y el cálculo de precios: se eliminan filas bloqueadas como hace el núcleo, evitando crear precios disponibles en cero. El proceso se detiene si existe `payment_logs`, cuya estructura no aparece en el respaldo. Sintaxis PHP, JS y JSON comprobadas.
- **Documentación y subida:** Actualizados `manual_tecnico_plugin_reda_alojamiento.md`, `LOG_DESARROLLO_REDA.md`, `lista_archivos_aplicacion.md` y únicamente las rutas de `subir_archivos_puntuales.sh`.
- **Estado:** Pendientes subida, compilación y pruebas en Vesta; no se ejecutó el reinicio ni se modificó la base de datos.

## Eliminación de verificaciones KYC

- **Fecha:** 27 de noviembre de 2026.
- **Tarea:** KYC: acción de administrador "Eliminar verificación" (un KYC aprobado por error, o a rehacer, debe poder eliminarse de forma segura para que el usuario vuelva a enviarlo) y pestaña "Eliminadas" con el historial consultable desde el admin.
- **Respaldo:** `documentacion-torbian-2/BD/appvac_torbDev2-20261127-1924.sql`, del día actual. Hallazgos: 3 usuarios verificados manualmente (1, 21 y 36), 3 solicitudes, 10 documentos y 55 eventos; `eventos_kyc.user_id` no tiene clave foránea y `eventos_kyc.solicitud_id` es `ON DELETE SET NULL`; los demás vínculos (documentos, solicitudes, usuarios_kyc) son `RESTRICT`, así que el orden de borrado importa; el `detalle` de los eventos no contiene datos personales (solo tipos, ids y estados).
- **Decisiones del usuario:** conservar la auditoría sin datos personales y consultarla desde el admin; avisar al usuario por correo.
- **Diseño:** `KycService::eliminarVerificacion()` (transacción con bloqueo de la fila del usuario; borra documentos, solicitudes y reinicia `usuarios_kyc`; evento `kyc_eliminado` con motivo; archivos físicos tras confirmar); evento `VerificacionKycEliminada` -> correo al usuario; ruta POST `admin/reda/kyc/{id}/eliminar`; pestaña "Eliminadas" y pantalla de historial del usuario.
- **Progreso:** (se va registrando abajo)
  - Hecho: `src/Events/VerificacionKycEliminada.php` (nuevo), `KycDocumentoService::eliminarArchivosFisicos()`, `KycService::eliminarVerificacion()` (+ cabecera). `php -l` correcto.
  - Hecho: `NotificacionesKycService` (correo `eliminada`) y provider (escucha), `ConsultaKycAdmin` (contador, `listarEliminaciones()`, `historialUsuario()`), `EtiquetasKyc`, `KycAdminController` (`eliminar`, `eliminadas`, `historial`), `routes/kyc.php`, vistas `admin/kyc/partials/pestanas`, `eliminadas`, `historial` e `index` (usa el parcial). Falta: botón y modal en `detalle.blade.php`, JS, SCSS, `es.json`, pruebas, documentación y lista de subida.
  - Hecho: `detalle.blade.php` (card y modal), `eliminarVerificacionKyc.js` (nuevo), `detalleKyc.js`, `sass/admin/main.scss` (`.reda-kyc-motivo`), `es.json` (+33). Falta: pruebas (PHP y JS), documentación, lista de subida y cierre.
  - Hecho: pruebas (87 de la función, 18 de interfaz, 11 suites de regresión en verde), `lista_archivos_aplicacion.md`, manual técnico, `LOG_DESARROLLO_REDA.md`, `REDA_PAUTAS_DESARROLLO.md` y `subir_archivos_puntuales.sh` (18 rutas). Estado final: tarea terminada, pendiente de subir y probar en Vesta por el usuario.
