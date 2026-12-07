# Registro previo de cambios en curso

- **Fecha:** 7 de diciembre de 2026.
- **Tarea:** Retirar los métodos y datos bancarios ficticios de demostración y restablecer la selección de métodos configurados en el backend.
- **Respaldo:** `documentacion-torbian-2/BD/appvac_torbDev2-20261207-0529.sql`; vigente. Contiene tres reservas, tres mensajes de pago y tres subtipos históricos, sin referencias huérfanas en esos registros; no hay bancos registrados.
- **Estado:** Se preservará la lectura histórica y la privacidad del chat. En curso: retirar la sustitución del selector, datos ficticios y aceptación, sin modificar datos.
- **Avance:** Modificados `RedaPaymentController.php`, `PasarelaPagoController.php`, `PlantillasTextoService.php`, `config/reda-alojamiento.php`, `resources/views/general/main_head.blade.php`, `resources/views/general/main_footer.blade.php`, `resources/js/vistas/pago/frontend/pagos.js` y `resources/lang/es.json` dentro del plugin. Los pagos ficticios en curso se redirigen a seleccionar nuevamente.
- **Pruebas preparadas:** `tests/Feature/PagosDemostracionTest.php` conserva KYC y cubre la transición de sesiones antiguas y la validación bancaria sin casilla ficticia.
- **Pasarela:** La vista original usa `gateways.data`, no la tabla `banks`; el respaldo contiene datos bancarios configurados. Deben verificarse antes de recibir pagos.
- **Cierre:** Actualizados `manual_tecnico_plugin_reda_alojamiento.md`, `LOG_DESARROLLO_REDA.md` y la lista de `subir_archivos_puntuales.sh`. Sintaxis PHP, JavaScript y JSON revisada; pendientes subida, compilación y pruebas en Vesta.
- **Seguimiento:** El respaldo `documentacion-torbian-2/BD/appvac_torbDev2-20261207-1133.sql` confirma tablas de reservas y mediaciones vacías y cola de adjuntos vacía. El usuario confirmó que la reversión aún no se ha subido; conservar la lista de subida hasta completar el despliegue y las pruebas.
