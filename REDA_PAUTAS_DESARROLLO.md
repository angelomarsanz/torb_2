# Pautas de Desarrollo y Notas Técnicas - Plugin REDA Alojamiento

Este archivo contiene directrices críticas, observaciones técnicas y reglas de negocio que deben tenerse en cuenta al realizar modificaciones en el código para asegurar la estabilidad, consistencia e integridad del sistema.

---

## 1. Consistencia de Botones "Reservar" / "Ver reserva"

### Contexto
El botón de reservación se inyecta dinámicamente en tres vistas principales:
1.  **Index/Home:** Tarjetas de propiedades recomendadas.
2.  **Detalle de Propiedad:** Vista individual de cada alojamiento.
3.  **Mis Viajes (`/trips/active`):** Listado de reservaciones del usuario.

### Directrices Críticas
- **Fuente de Verdad Única:** Cualquier cambio en la lógica de decisión debe originarse en el servidor, específicamente en `RedaBookingController@getActiveBookingPropertyIds`. Este método genera la "Lista Blanca" que el frontend utiliza.
- **Sincronización Bidireccional:** El script `reserve-injection.js` debe procesar los datos de la misma manera para las tres vistas. Nunca implementes lógica de filtrado por texto del DOM en una vista que no esté respaldada por la lógica del servidor.
- **Prioridad de la Fecha:** La vigencia de la estancia (`end_date`) tiene precedencia absoluta. Si la fecha ya pasó, el botón DEBE revertirse a "Reservar" (o mantenerse como tal), ignorando estatus de "Pendiente" que puedan persistir en la base de datos.
- **Exclusión de Consultas:** Se consideran "Consultas" (Inquiries) y deben ser ignoradas para el texto "Ver reserva" todos aquellos registros que no tengan un pago asociado (`transaction_id` o `payment_method_id`).

## 2. Disponibilidad de Reservas para el Mismo Día

- **Reservas para hoy:** La fecha actual puede seleccionarse como llegada cuando sus noches estén disponibles y resten al menos 12 horas del día en la zona horaria aplicable al alojamiento. Este margen permite verificar el pago y preparar la propiedad para recibir al huésped.
- **Validación real del rango:** El aviso «Las fechas no están disponibles» solo debe mostrarse cuando alguna noche incluida en la estancia elegida esté realmente ocupada o bloqueada. No debe mostrarse únicamente porque la llegada sea hoy, por la hora del día o por una discrepancia entre formatos de fecha.
- **Sincronización de fechas:** Al comunicar las fechas seleccionadas al core, conservar el mismo día calendario; usar un formato inequívoco (ISO `Y-m-d`) para evitar que las preferencias regionales interpreten como otro día la llegada o salida.
- **Primera fecha sugerida:** Al abrir el calendario, proponer la fecha de hoy si es elegible según el margen de 12 horas y está libre; en caso contrario, avanzar a la primera fecha futura disponible. Mantener bloqueadas y sombreadas las demás fechas ocupadas.
- **Sincronización de disponibilidad persistida:** Al cancelar o borrar lógicamente una reserva, verificar que las noches generadas en `property_dates` se liberen de forma consistente. `property_dates` no almacena el ID de la reserva y también puede contener bloqueos manuales; por ello no se deben liberar fechas solo por coincidencia de rango. Las correcciones de filas residuales deben basarse en evidencia verificable (reserva eliminada, rango, fechas y marcas de tiempo), preservando otras reservas activas y bloqueos manuales.

---

## 3. Estabilidad del Frontend (MutationObservers)

### Observaciones Técnicas
- **Ciclos Infinitos:** Existe un alto riesgo de recursividad infinita entre `ocultar-consultas.js` y `reserve-injection.js` ya que ambos modifican el DOM y se observan mutuamente.
- **Protecciones Obligatorias:**
    - Usar técnicas de **Debouncing** (mínimo 300-500ms) para agrupar cambios del DOM.
    - Implementar banderas de estado (`isScanning`, `isFiltering`) para evitar ejecuciones concurrentes.
    - Configurar los observadores para ignorar cambios en sus propios contenedores (`.reda-reserve-btn`, `#reda-empty-state-message`).

---

## 4. Manejo de Traducciones en JavaScript

- **Global RedaAlojamientoJson:** Siempre utiliza `window.RedaAlojamientoJson` para acceder a las traducciones.
- **Robustez:** Siempre proporciona un *fallback* en español literal si la clave no existe:
  `const texto = window.RedaAlojamientoJson["Clave"] || "Texto por defecto en español";`
- **Contexto de Error:** Asegúrate de que las variables de traducción estén disponibles dentro de los *callbacks* de AJAX y manejadores de eventos.

---

## 5. Integridad del Core (Laravel vRent)

- **Relaciones:** El modelo `Bookings` del núcleo utiliza `currency` (en singular). No uses `currencies` en consultas de Eloquent o accesos a propiedades.
- **No Modificar Originales:** Sigue estrictamente la regla de inyectar funcionalidad vía Middleware o JavaScript. Si es inevitable modificar un archivo original, delimita el cambio con:
  `// INICIO PLUGIN REDA` ... `// FIN PLUGIN REDA`.

---

## 6. Documentación Obligatoria y Puntos de Control en Tiempo Real

- Cada nueva función o archivo debe registrarse en:
    1.  `manual_tecnico_plugin_reda_alojamiento.md` (Descripción funcional/técnica).
    2.  `LOG_DESARROLLO_REDA.md` (Resumen del avance diario).
    3.  Este archivo (`REDA_PAUTAS_DESARROLLO.md`) si introduce una nueva regla de consistencia o precaución técnica.
- **Punto de Control Previo en Tiempo Real (`previo_cambios_realizados.md`):**
    - **Antes de modificar:** Leer obligatoriamente `previo_cambios_realizados.md` para comprobar si hubo interrupciones imprevistas (caídas de internet o electricidad) y refrescar la memoria sobre el estado del trabajo.
    - **Reinicio limpio:** Tras refrescar la memoria, vaciar/reiniciar el archivo con la nueva tarea activa para evitar basura acumulada.
    - **Registro en progreso:** Durante procesos extensos o cambios de múltiples archivos, registrar progresivamente en `previo_cambios_realizados.md` cada archivo modificado o creado con un breve resumen en tiempo real como salvaguarda.

---

## 7. Entorno de Trabajo y Prohibición de Compilación/Comandos en Cloud Shell Editor

- **Cloud Shell Editor es ÚNICAMENTE repositorio de código fuente:**
  - Solo se crean, modifican y guardan archivos fuente (`.js`, `.scss`, `.php`, `.blade.php`, `.json`, `.md`).
  - **PROHIBIDO COMPILAR / MINIFICAR:** NUNCA ejecutar `npm run dev`, `npm run prod`, `npx mix`, `webpack` ni generar archivos `.min.js` o `.min.css` en este entorno.
  - **PROHIBIDO EJECUTAR ARTISAN / MIGRACIONES:** NUNCA ejecutar `php artisan ...` en Cloud Shell. Las migraciones solo se redactan, no se ejecutan aquí.
- **Servidor Vesta de Desarrollo:**
  - Es el único lugar donde se suben los archivos fuente vía FTP (`subir.sh` o `subir_archivos_puntuales.sh`).
  - Es el único lugar donde se compila (`./compilar.sh`) y donde se ejecutan las migraciones (`sudo -u appvac php8.2 artisan migrate`) y las pruebas funcionales.
- **PROHIBIDO MODIFICAR O EJECUTAR LOS SCRIPTS DE SUBIDA (`subir.sh` y `subir_archivos_puntuales.sh`):**
  - La IA NUNCA debe ejecutar `./subir.sh` ni `./subir_archivos_puntuales.sh`.
  - La IA NUNCA debe modificar el contenido de `subir.sh` ni de `subir_archivos_puntuales.sh`. Esos scripts son de gestión exclusiva y manual del usuario.
- **PROTOCOLO DE COMANDOS (SUGERIR Y DETENER):**
  - La IA NUNCA debe ejecutar comandos de consola directamente (`php artisan ...`, `npm run ...`, `./compilar.sh`, etc.).
  - Siempre debe sugerir por escrito el comando que el usuario debe ejecutar en el servidor (ej: *"Por favor ejecute en el servidor Vesta: `sudo -u appvac php8.2 artisan migrate`"* o *"Por favor ejecute `./compilar.sh`"*).
  - La IA debe **DETENER su respuesta** en ese punto y esperar a que el usuario confirme la ejecución para reactivar y proseguir con el siguiente paso.

---

## 8. Modalidad de Trabajo Autónomo de la IA y Reporte Final

- **Ejecución Directa y Continua:** La IA debe realizar los cambios, ajustes y creaciones de código fuente en los archivos del proyecto de forma autónoma e independiente, **sin hacer pausas intermedias** ni requerir la aceptación o rechazo manual del usuario paso a paso.
- **Punto de Control Progresivo:** Como medida de salvaguarda ante interrupciones imprevistas (fallas eléctricas o de internet), la IA registrará progresivamente en tiempo real el avance y los archivos intervenidos en `previo_cambios_realizados.md`.
- **Documentación Completa y Reporte Final:** Al culminar todas las modificaciones solicitadas, la IA cumplirá obligatoriamente con la documentación en `LOG_DESARROLLO_REDA.md`, `manual_tecnico_plugin_reda_alojamiento.md` y cabeceras de código, y presentará al usuario un informe final completo, claro y pedagógico con el detalle técnico de todo lo realizado y las indicaciones pertinentes para el servidor Vesta de desarrollo.


---

## 9. Verificación de identidad (KYC)

- **La autoridad es el servidor.** La interfaz solo guía; publicar y reservar se bloquean en el servidor (middleware por acción, observadores de modelo y política). `KycService` es el único que cambia el estado y los modelos KYC no se escriben directamente.
- **Consulta del chat.** `ChatController` crea la consulta como `Bookings` con `status='Inquiry'` (versiones anteriores, vacío). El bloqueo KYC trata ambos valores como consulta y solo impide convertirla en una reserva real. No cambiar uno de estos valores sin revisar `BloqueoKycObserver`.
- **Avisos del KYC.** Nunca deben interrumpir el flujo: se ejecutan protegidos y los correos salen tras responder la petición. No incluir en un correo el texto libre del administrador ni datos del documento. Los fallos, expiraciones y pérdidas se avisan solo si los decidió Didit; el error técnico al crear la sesión no se notifica.
- **Permiso `manage_kyc`.** La lista de permisos se guarda para siempre en caché: tras migrar o cambiar permisos hay que ejecutar `artisan cache:clear`; si no, Roles muestra el grupo sin casilla y el menú del administrador no aparece.
- **Despliegue.** `vendor/reda/reda-alojamiento` debe ser un enlace simbólico a `packages/Reda/RedaAlojamiento`; si una subida lo reemplaza por una copia, Laravel carga un plugin viejo. No subir `vendor/`, `node_modules/` ni `.env`.
- **Eliminar una verificación.** Solo `KycService::eliminarVerificacion()` borra datos KYC (con permiso `manage_kyc`, motivo y transacción con bloqueo de la fila del usuario). Los archivos físicos se borran después de confirmar la base, nunca antes. Los eventos de auditoría se conservan: no deben contener datos personales, así que no agregar nombre, número de documento ni dirección al `detalle` de un evento. El motivo de una eliminación no se envía al usuario ni viaja en el evento.

---

## 10. Pagos de confirmación manual (Pago Móvil, Binance USDT, Transferencia Bancaria)

- **Fuente única de reconocimiento.** Un gateway es manual solo si su `module.json` tiene `"offline": true`; se consulta con `isOfflineGateway($alias)`. No volver a comparar alias fijos (`'directbanktransfer'`) en el núcleo ni en el plugin. Cada medio conserva su alias real.
- **Nuevo medio manual (p. ej. BinanceUsdt).** Crear el addon con `offline: true`, su `Processor` (extiende `ManualPaymentProcessor`), `Response` (extiende `ManualPaymentResponse`) y `View` (extiende `ManualPaymentView`), su configuración y una migración del plugin que inserte su fila en `gateways` (inactiva). No hace falta tocar el núcleo. El alias debe ser el nombre del módulo en minúsculas.
- **Gateway no depende del plugin.** `Modules/Gateway` no puede referenciar `Reda\`; la dirección permitida es plugin → Gateway y addon → Gateway (hay una prueba que lo vigila). La infraestructura es neutral: acepta cualquier "pagable" polimórfico, de modo que el checkout de planes de negocios pueda reutilizarla con su propio `ManualPaymentContext`.
- **Montos.** Siempre se calculan en el servidor con `Common::convert_currency` y las tasas de Ajustes > Divisas; nunca se acepta un monto, divisa ni dato del destinatario enviados por el navegador. La divisa se guarda por id y debe estar activa. Si el footer ya está en la divisa del medio no se convierte (evita discrepancias de redondeo).
- **Ningún pago manual acredita nada antes de la aprobación.** `PaymentController` deja la reserva en `Pending`/`Processing`, bloquea las fechas en `bank_dates` y notifica al administrador; solo `updateBookingStatus` acepta, crea el Payout y acredita la billetera.
- **Comprobantes.** JPG, JPEG, PNG, WEBP y PDF por MIME real, máximo 3 archivos (`bookings.attachment` es varchar 191). Si el pago falla se borran. Mientras exista un pago manual `pending` de la reserva no se permite otro (`PendingPaymentGuard`).
- **Trazabilidad.** `manual_payments` conserva monto esperado, divisa, tasa y datos del destinatario al momento de pagar. Si la migración no se ejecutó, los pagos no se interrumpen (solo se registra una advertencia).
- **`bank_dates`.** Se escribe únicamente con `PaymentController::registerBankDates()` (fechas únicas, una sola inserción). No volver a insertar dentro de un bucle.
- **Incidencia conocida, sin corregir.** `PaymentController::update()` tiene `if (!$data['paymode'] == 'Bank')`, siempre falso: con un gateway automático acredita la billetera pero no crea el `Payout`. Corregirlo cambia el comportamiento financiero de las pasarelas automáticas y requiere una decisión aparte.
- **Despliegue.** Subir los archivos, ejecutar `sudo -u appvac php8.2 artisan migrate`, `composer dump-autoload` si el autoloader es optimizado, `optimize:clear`, compilar (Reda Alojamiento) y activar PagoMovil en Addons.
