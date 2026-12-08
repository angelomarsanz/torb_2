# Registro previo de cambios en curso

- **Fecha:** 8 de diciembre de 2026.
- **Tarea:** Pagos de confirmación manual compartidos (Modules/Gateway) y addon Pago Móvil (alias `pagomovil`).
- **Decisiones del usuario:** reconocimiento central con `module.json` `"offline": true`; alias reales por medio; servicios compartidos en `Modules/Gateway` (sin dependencias hacia el plugin); aviso al administrador en todo `update()` manual; bloqueo de comprobantes duplicados; mensaje al anfitrión obligatorio; corregir `bank_dates` (incluida migración de limpieza); no corregir el Payout de gateways automáticos (incidencia aparte); nombres en inglés dentro de Gateway y tabla `manual_payments`.
- **Hallazgo:** el permiso existente `payment_settings` protege Ajustes > Métodos de pago; se reutiliza para la configuración de Pago Móvil (no se crea permiso nuevo ni se toca Roles).
- **Núcleo modificado:** `Modules/Gateway/{Entities/GatewayModule.php,Http/helper.php,Providers/GatewayServiceProvider.php}`, `app/Http/Controllers/{PaymentController.php,BookingController.php,Admin/BookingsController.php}`, `resources/views/{admin/bookings/detail.blade.php,trips/active.blade.php}`, `modules_statuses.json`.
- **Creado:** infraestructura `Modules/Gateway/{Contracts,Processor,Response,Views,Services/ManualPayments,Entities/ManualPayment.php,Database/Migrations,Resources/views/manual}`; addon `Modules/PagoMovil`; en el plugin `PasarelaPagoController` (generalizado), migración de la fila `pagomovil`, `pagosManuales.js`, `formularioPagoManual.js`, estilos y traducciones; `tests/Feature/PagosManualesTest.php`.
- **Estado:** implementación y documentación completas. Sin ejecutar (política del entorno): subida, migraciones, compilación y pruebas se realizan en Vesta.
- **Ampliación (8-dic, tarde):** addon `Modules/BinanceUsdt` (USD fijo), `AdminImageStorage`, `resolveCurrency()` en Gateway, migración de la fila `binanceusdt`; ver `LOG_DESARROLLO_REDA.md`.
