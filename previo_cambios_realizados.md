# Registro previo de cambios en curso

## Fusión de plantillas y pagos manuales

- **Fecha:** 9 de diciembre de 2026.
- **Tarea:** Resolver la fusión del ajuste local de plantillas y los cambios remotos de pagos manuales.
- **Avance:** Conservados ambos registros y combinadas las listas de subida; Git fusionó automáticamente el manual y los archivos de aplicación.
- **Archivos intervenidos:** `LOG_DESARROLLO_REDA.md`, `previo_cambios_realizados.md` y la lista de `subir_archivos_puntuales.sh`.
- **Precaución:** Verificar en Vesta los cambios previos de pagos aún no confirmados y revisar las migraciones, incluida la limpieza de `bank_dates`, antes de desplegar.

## Plantillas de información adicional

- **Fecha:** 7 de diciembre de 2026.
- **Tarea:** Corregir el fallo de carga de plantillas de solicitud en Vesta.
- **Respaldo:** `documentacion-torbian-2/BD/appvac_torbDev2-20261207-1552.sql`, generado internamente a las 14:51:46; vigente. La mediación 25 corresponde a la reserva 109, con agente asignado, alojamiento, fechas, participantes y desglose; existe una plantilla de solicitud con variables.
- **Diagnóstico:** El log de Vesta confirma que el controlador invoca `opcionesSolicitudInformacion()` sin la reserva, mientras el servicio exige un argumento. El código local ya pasa la reserva; el manifiesto anterior solo subió archivos del editor y no el controlador.
- **Precaución:** Los cambios previos de restauración de pagos siguen sin confirmación de despliegue; consultar `LOG_DESARROLLO_REDA.md` antes de desplegarlos.
- **Avance:** Preparados `packages/Reda/RedaAlojamiento/src/Http/Controllers/Disputa/InformacionAdicionalController.php` y `packages/Reda/RedaAlojamiento/src/Http/Controllers/Admin/Disputa/MensajeController.php` para subir las llamadas compatibles; únicamente se precisaron sus comentarios, ya que las llamadas locales eran correctas.
- **Cierre:** Actualizados `manual_tecnico_plugin_reda_alojamiento.md`, `LOG_DESARROLLO_REDA.md` y el manifiesto `subir_archivos_puntuales.sh`. Pendientes subida y prueba funcional en Vesta.

## Pagos manuales

- **Fecha:** 8 de diciembre de 2026.
- **Tarea:** Pagos de confirmación manual compartidos (Modules/Gateway) y addon Pago Móvil (alias `pagomovil`).
- **Decisiones del usuario:** reconocimiento central con `module.json` `"offline": true`; alias reales por medio; servicios compartidos en `Modules/Gateway` (sin dependencias hacia el plugin); aviso al administrador en todo `update()` manual; bloqueo de comprobantes duplicados; mensaje al anfitrión obligatorio; corregir `bank_dates` (incluida migración de limpieza); no corregir el Payout de gateways automáticos (incidencia aparte); nombres en inglés dentro de Gateway y tabla `manual_payments`.
- **Hallazgo:** el permiso existente `payment_settings` protege Ajustes > Métodos de pago; se reutiliza para la configuración de Pago Móvil (no se crea permiso nuevo ni se toca Roles).
- **Núcleo modificado:** `Modules/Gateway/{Entities/GatewayModule.php,Http/helper.php,Providers/GatewayServiceProvider.php}`, `app/Http/Controllers/{PaymentController.php,BookingController.php,Admin/BookingsController.php}`, `resources/views/{admin/bookings/detail.blade.php,trips/active.blade.php}`, `modules_statuses.json`.
- **Creado:** infraestructura `Modules/Gateway/{Contracts,Processor,Response,Views,Services/ManualPayments,Entities/ManualPayment.php,Database/Migrations,Resources/views/manual}`; addon `Modules/PagoMovil`; en el plugin `PasarelaPagoController` (generalizado), migración de la fila `pagomovil`, `pagosManuales.js`, `formularioPagoManual.js`, estilos y traducciones; `tests/Feature/PagosManualesTest.php`.
- **Estado:** implementación y documentación completas. Sin ejecutar (política del entorno): subida, migraciones, compilación y pruebas se realizan en Vesta.
- **Ampliación (8-dic, tarde):** addon `Modules/BinanceUsdt` (USD fijo), `AdminImageStorage`, `resolveCurrency()` en Gateway, migración de la fila `binanceusdt`; ver `LOG_DESARROLLO_REDA.md`.
