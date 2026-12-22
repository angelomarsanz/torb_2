# Registro previo de cambios en curso

- **Fecha:** 22 de diciembre de 2026.
- **Tarea:** Agregar al formulario del administrador `/admin/edit-customer/{id}` los campos del perfil que faltan (género, dónde vive, fecha de nacimiento, descripción, tipo y número de documento) para que pueda corregirlos a pedido del cliente.
- **Respaldo de BD:** `documentacion-torbian-2/BD/appvac_torbDev2-20261222-1157.sql` (del día, ya revisado en la tarea anterior: `user_details` con `about`, `date_of_birth`, `gender`, `live` y, desde hoy, `tipo_documento_identidad` y `numero_documento_identidad`).
- **Análisis:** el formulario admin ya edita nombre, apellido, correo, teléfono, contraseña y estado (`CustomerController@update`, guarda solo `users`). No toca `user_details`. La vista y el controlador son originales: se inyectan los campos por JS y un middleware del plugin guarda los detalles después de que el controlador confirma el guardado.
- **Plan:** servicio `PerfilClienteAdmin` (valores, validación, guardado), middleware `GuardarPerfilClienteAdmin` en `POST admin/edit-customer/{id}`, JS admin `camposPerfilCliente.js` (entrada en webpack.mix.js y carga condicional en el pie del admin), es.json, pruebas, documentación.
- **Progreso:**
  - Hecho: PerfilClienteAdmin (servicio), GuardarPerfilClienteAdmin (middleware), provider (alias + POST admin/edit-customer/{id}), main_footer admin, camposPerfilCliente.js, webpack.mix.js (+2 líneas, conserva finales de línea), es.json. Falta: pruebas, documentación.
  - Hecho: pruebas (t_perfil_cliente_admin 38, UI 18, roturas detectadas; suites KYC en verde), lista_archivos_aplicacion.md, manual y LOG. Falta compilar y revisar en Vesta.
