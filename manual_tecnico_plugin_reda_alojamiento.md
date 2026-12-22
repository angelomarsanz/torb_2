# Documentación de Archivos del Plugin RedaAlojamiento

## Botones de publicación del encabezado

### `packages/Reda/RedaAlojamiento/resources/sass/main.scss` — Botones de publicación
    El botón de alojamiento conserva su estado normal y usa fondo gris claro y texto del color principal al pasar el cursor o recibir foco visible. El botón de negocio usa borde y texto del color principal sobre fondo transparente, y cambia a fondo principal y texto blanco en esos estados, tanto en escritorio como en el menú móvil.

## Logo del encabezado en móvil

### `packages/Reda/RedaAlojamiento/resources/sass/main.scss` — Logo del encabezado
    En las vistas móviles, el logo de `.navbar-brand` limita su ancho y calcula la altura automáticamente (`height: auto`, `object-fit: contain`) para conservar sus proporciones.

## Presentación de resultados de búsqueda

### `resources/views/search/view.blade.php`
    Identifica las secciones para ordenar los filtros, el mapa y la lista en móvil, muestra una indicación traducida y carga el JavaScript de búsqueda sin minificar.

### `public/js/map-search.js`
    Genera una única variante de tarjeta con las clases visuales del home, conserva las acciones de favoritos y los enlaces con las fechas y huéspedes y mantiene la búsqueda, los marcadores y la paginación existentes.

### `packages/Reda/RedaAlojamiento/resources/sass/main.scss`
    Adapta exclusivamente los resultados de búsqueda: dos columnas junto al mapa en escritorio, filtros desplazables, mapa y una columna de tarjetas en móvil, imágenes de proporción uniforme y mapa redondeado.

### `packages/Reda/RedaAlojamiento/resources/lang/es.json`
    Incluye la indicación para explorar los resultados mediante el mapa o la lista.

### `subir_archivos_puntuales.sh`
    Su lista de rutas contiene únicamente los archivos de este ajuste (vista, `map-search.js`, SCSS, `es.json` y los archivos de documentación y control). El SCSS debe compilarse en Vesta con `./compilar.sh`.

## Documentación y manifiesto de subida

Las directrices de `.github/copilot-instructions.md` incluyen en el manifiesto los archivos de documentación y control modificados fuera de `documentacion-torbian-2`, además de los archivos de aplicación correspondientes; se excluye el contenido de esa carpeta. `subir_archivos_puntuales.sh` contiene exclusivamente las rutas seleccionadas para la subida y no se ejecuta durante el desarrollo local.

## Presentación del panel y perfil del usuario

### `packages/Reda/RedaAlojamiento/resources/js/general/navegacionUsuario.js`
    `agregarBarraMovilUsuario()` construye la barra inferior con los enlaces existentes y el modal original; permite identificar el panel como página actual sin alterar el comportamiento del perfil. `agregarEncabezadoArea()` antepone el encabezado común (avatar, título y subtítulo) reutilizando el avatar original y la ruta de fotografías; lo usa el Inbox.

### `packages/Reda/RedaAlojamiento/resources/js/vistas/dashboard/panelUsuario.js`
    `textoPanel()` obtiene traducciones; `agregarEncabezadoPanel()` reutiliza el avatar y la ruta de fotografías; `organizarResumenPanel()` presenta los contadores y accesos existentes; `organizarActividadPanel()` adapta reservas y transacciones y enlaza sus listados; `agregarAccesosPanel()` reutiliza la ruta de publicación y añade el acceso a tutoriales con el nombre configurado. La barra móvil usa el módulo compartido y las reservas y transacciones conservan sus datos y acciones originales.

### `packages/Reda/RedaAlojamiento/resources/js/vistas/dashboard/alojamientosUsuario.js`
    `organizarAlojamientosUsuario()` adapta el listado original sin sustituir sus controles. `agregarCalendarios()` añade una acción a cada tarjeta y consulta con animación de espera; espera a que termine la apertura, cierra el aviso con Bootstrap y abre el calendario tras el evento de cierre, evitando la limpieza anticipada del componente global. `consultarDisponibilidad()` recupera las fechas autorizadas, `texto()` obtiene traducciones y `mostrarCalendario()` presenta un Flatpickr de solo lectura con noches ocupadas tachadas y navegación accesible.

### `packages/Reda/RedaAlojamiento/resources/js/vistas/dashboard/favoritosUsuario.js`
    `organizarFavoritosUsuario()` adapta la lista original de alojamientos favoritos, añade el encabezado y la barra móvil y permite activar el corazón mediante teclado sin reemplazar su confirmación ni su petición. `actualizarControlFavorito()` sincroniza el nombre y estado accesibles con el estado actualizado por el código original. Se conservan el estado vacío, los enlaces y la paginación.

### `packages/Reda/RedaAlojamiento/resources/js/vistas/dashboard/resenasUsuario.js`
    `organizarResenasUsuario()` adapta las vistas de reseñas recibidas y realizadas, sus tarjetas, estados vacíos y modal con los componentes del área de usuario, conservando las pestañas, acciones y paginaciones originales. `agregarNavegacionResenas()` incorpora enlaces entre ambas vistas usando las rutas del menú existente y señala la vista actual.

### `packages/Reda/RedaAlojamiento/resources/js/vistas/dashboard/publicacionAlojamiento.js`
    `organizarPublicacionAlojamiento()` incorpora el encabezado y la navegación móvil compartidos a la creación y edición del alojamiento. `organizarCreacion()` presenta el formulario original en una tarjeta; `organizarPasos()` adapta la navegación y secciones existentes, identifica el paso activo y lo deja visible en móvil; `asociarEtiquetas()` vincula las etiquetas con los campos de creación y datos básicos. Se conservan formularios, rutas, controles, validaciones y eventos originales.

### `packages/Reda/RedaAlojamiento/resources/js/vistas/dashboard/reservacionesUsuario.js`
    `organizarReservacionesUsuario()` adapta `/my-bookings` con el encabezado, navegación móvil y tarjetas compartidas, conserva el filtro, la paginación y las acciones originales y añade «Enviar mensaje» con el ID de la reserva.

### `packages/Reda/RedaAlojamiento/resources/js/vistas/dashboard/viajesUsuario.js`
    `organizarViajesUsuario()` adapta `/trips/active` con el encabezado, navegación móvil y tarjetas compartidas, conserva el filtro, la paginación y las acciones originales, añade «Enviar mensaje» al anfitrión y agrupa las acciones aun si la de reserva ya fue insertada.

### `packages/Reda/RedaAlojamiento/resources/js/general/enlaceChatReserva.js`
    `agregarEnlaceChatReserva()` añade a una tarjeta de reservación o viaje un enlace accesible al Inbox con el ID de su reserva y el nombre de la contraparte.

### `packages/Reda/RedaAlojamiento/resources/js/vistas/experiencia/indexExperiencias.js`
    `organizarNegociosUsuario()` identifica la barra de creación dentro del panel del índice, evitando los enlaces del menú; añade el encabezado y navegación móvil compartidos y aplica clases a las tarjetas existentes. El controlador de eliminación conserva la confirmación y sus acciones originales.

### `packages/Reda/RedaAlojamiento/resources/js/vistas/experiencia/interfazCalificacionesNegocio.js`
    `organizarCalificacionesNegocio()` identifica el panel principal dentro de la columna de contenido, sin confundirlo con el panel del menú lateral; adapta las páginas de material QR y resumen de calificaciones con el encabezado, tarjetas y barra móvil comunes, permite abrir el buscador con teclado y mantiene descargas, filtros, enlaces y paginación existentes. `agregarNavegacionCalificaciones()` reutiliza los enlaces del menú para navegar entre ambas páginas e identifica la actual.

### `packages/Reda/RedaAlojamiento/resources/js/vistas/disputa/disputas/indexDisputas.js`
    `organizarInterfazMediaciones()` incorpora el encabezado y la barra móvil compartidos al panel de mediaciones sin reemplazar sus controles. El script conserva la carga por estados, selección, cronograma, chat, historial y visor de archivos.

### `packages/Reda/RedaAlojamiento/resources/js/vistas/experiencia/interfazPasosNegocio.js`
    `organizarInterfazPasosNegocio()` adapta el menú y las secciones existentes de los ocho pasos del negocio con el encabezado, tarjetas y navegación móvil compartidos; identifica y desplaza el paso activo dentro del menú. `asociarEtiquetasDescripcion()` vincula las etiquetas de nombre, descripción y categoría con sus campos sin modificar sus valores ni eventos.

### `packages/Reda/RedaAlojamiento/resources/js/vistas/experiencia/formularioDePasosExperiencias.js`
    Inicializa la presentación compartida y mantiene las validaciones, carga de imágenes, productos y servicios, horarios, ubicación y selección de planes existentes. El desplazamiento del paso activo se realiza en el menú, sin desplazar toda la página.

### `packages/Reda/RedaAlojamiento/resources/js/general/menus/menuLateralUsuario.js`
    `identificarMenusUsuario()` marca el menú lateral original y el modal móvil del usuario autenticado para que compartan la identidad visual. Señala en el móvil el enlace correspondiente a la ruta actual y abre sus grupos superiores cuando procede; conserva los enlaces, contadores y controles de los submenús. `identificarMenuVisitante()` adapta el modal de visitantes, añade una bienvenida traducida con el nombre configurado y señala la ruta actual sin sustituir sus enlaces. `menuLateralUsuario()` elige la presentación según la sesión y sigue inyectando las opciones y coordinando sus eventos y contadores.

### `packages/Reda/RedaAlojamiento/resources/js/vistas/dashboard/perfilUsuario.js`
    `organizarNavegacionPerfil()` adapta las pestañas originales en las cuatro pantallas del perfil: añade iconos, identifica la pestaña activa, incorpora una indicación traducida para deslizar y procura que la opción activa quede visible en móvil. `organizarEncabezadoPerfil()` reutiliza el avatar y el enlace a Fotos para mostrar el mismo encabezado en las cuatro pantallas. `organizarSeccionesPerfil()` aplica clases a los controles existentes de fotos, verificación y contraseña y asocia las etiquetas de contraseña; `organizarSelectorFotoPerfil()` muestra selectores independientes para archivo y cámara, solicita la cámara frontal mediante `capture="user"`, mantiene una sola selección bajo el nombre original del formulario, muestra vista previa y valida el formato admitido antes de enviar. El acceso a cámara depende del dispositivo y navegador. `organizarPerfilUsuario()` adapta el formulario original de datos personales. La barra móvil se crea con `agregarBarraMovilUsuario()`; `textoPerfil()` obtiene traducciones con respaldo en español. No sustituye formularios, identificadores, rutas ni el mecanismo de carga de fotografías; conserva la tarjeta KYC y sus acciones. Si faltan elementos necesarios registra el problema en la consola.

### `packages/Reda/RedaAlojamiento/resources/sass/main.scss`
    Las clases `reda-area-usuario*` definen variables y elementos reutilizables para encabezados, navegación, tarjetas y botones; el encabezado del panel y perfil usa la imagen `public/front/img/encabezado-fondo-dashboard-rumi.webp` en escritorio y tablet, y `public/front/img/encabezado-fondo-dashboard-rumi-mobile.webp` en móvil, con texto oscuro y una transición clara para facilitar su lectura. En móvil las pestañas forman una fila desplazable con ajuste de posición, barra e indicación de deslizamiento. `reda-panel-usuario*` adapta el resumen, accesos y listados del dashboard; las tarjetas de publicación y tutoriales se muestran en columnas iguales en escritorio y apiladas en móvil, y su clase de icono admite SVG. Se adaptan los campos existentes de perfil y contraseña, la carga de fotos con un selector que reutiliza los estilos `reda-kyc-archivo`, y las tarjetas de verificación, incluida la tarjeta KYC inyectada. `reda-menu-lateral-usuario` y `reda-menu-movil-usuario` uniforman los menús compartidos, sus estados y contadores sin afectar el menú de visitantes; en escritorio las opciones activas originales y del plugin, incluidos submenús, comparten borde, fondo, color y peso de texto. La barra inferior se usa en el panel y las páginas del perfil. Se utiliza `--primary-color` y, cuando el navegador admite `color-mix`, se generan variantes claras y oscuras; en navegadores sin soporte se usan tonos neutros. La variable global actual es `#1dbf73` en `public/css/style.css`, no una opción dinámica del administrador.

### `packages/Reda/RedaAlojamiento/resources/views/general/main_footer.blade.php`
    Expone `siteName()` como `window.RedaNombreSitio` y los identificadores paginados para el calendario rápido en `properties`. Carga el script del perfil en `users/profile`, `users/profile/media`, `users/edit-verification` y `users/security`, el del panel en `dashboard`, el de alojamientos en `properties`, el de favoritos en `user/favourite`, el de reseñas en `users/reviews` y `users/reviews_by_you`, el de calificaciones de negocios en `reda/negocios/mis-calificaciones/qr` y `reda/negocios/mis-calificaciones/listado`, el de publicación en `property/create` y los pasos `listing/{id}/{step}`, el de reservaciones en `my-bookings` y el de viajes en `trips/active`.

### `packages/Reda/RedaAlojamiento/resources/sass/main.scss` — Alojamientos del usuario
    Estiliza filtros, tarjetas y calendario de consulta rápida con las variables del área de usuario; adapta imágenes, estados y acciones a móvil sin alterar los controles originales. El enlace de mensaje tiene tamaño táctil y foco visible. En viajes alinea las acciones de reserva y mensaje en escritorio y las apila en móvil. En reservaciones y viajes mantiene el estado vacío en el flujo de la página para que no cubra el filtro.

### `packages/Reda/RedaAlojamiento/routes/web.php` — Disponibilidad propia
    Protege la consulta de disponibilidad del anfitrión mediante la sesión y la ruta `reda/alojamientos/{idPropiedad}/disponibilidad`.

### `packages/Reda/RedaAlojamiento/src/Http/Controllers/General/RedaBookingController.php` — Disponibilidad propia
    `obtenerDisponibilidadPropia()` verifica que el alojamiento pertenezca al usuario antes de reutilizar `obtenerFechasOcupadas()`, que combina noches de reservas activas y fechas no disponibles, excluyendo la noche de salida salvo que esté bloqueada.

### `packages/Reda/RedaAlojamiento/resources/lang/es.json` — Disponibilidad propia
    Añade textos del calendario rápido, sus controles y mensajes de error, del acceso a tutoriales y de la etiqueta accesible del enlace de chat de reservaciones.

### `packages/Reda/RedaAlojamiento/resources/sass/main.scss` — Favoritos del usuario
    `reda-favoritos-usuario*` complementa las tarjetas compartidas del área de usuario, adapta el corazón a un control táctil y distingue su estado con las variables de color; mantiene el estado vacío dentro del flujo de la página.

### `packages/Reda/RedaAlojamiento/resources/sass/main.scss` — Reseñas del usuario
    `reda-resenas-usuario*` adapta tarjetas, fotografías, pestañas, acciones, estados vacíos y modal a escritorio y móvil con las variables compartidas; las pestañas originales se desplazan horizontalmente cuando no caben.

### `packages/Reda/RedaAlojamiento/resources/sass/main.scss` — Negocios del usuario
    Estiliza el encabezado, la acción de creación y las tarjetas de negocios, adaptando fotografías y acciones a escritorio y móvil con las variables del área de usuario.

### `packages/Reda/RedaAlojamiento/resources/sass/main.scss` — Calificaciones de negocios
    `reda-calificaciones-negocio*` adapta el material QR, tabla y tarjetas de calificaciones, búsqueda y modales con las variables del área de usuario; conserva las imágenes, estrellas y controles de las vistas.

### `packages/Reda/RedaAlojamiento/resources/sass/main.scss` — Mediaciones del usuario
    `reda-mediaciones-usuario*` adapta pestañas desplazables, tarjetas dinámicas, cronograma, panel lateral y modal del chat con las variables compartidas; en móvil organiza las imágenes y detalles dentro de cada tarjeta.

### `packages/Reda/RedaAlojamiento/resources/sass/main.scss` — Menú móvil de visitantes
    `reda-menu-movil-visitante` comparte las variables, panel, enlaces y estados del menú de usuario y adapta la bienvenida y los botones de publicación sin modificar el menú autenticado.

### `packages/Reda/RedaAlojamiento/resources/sass/main.scss` — Publicación de alojamientos
    Las clases `reda-publicacion*` presentan la creación y los pasos existentes con tarjetas, campos, acciones y navegación adaptables. En móvil la lista de pasos se desplaza horizontalmente y el calendario puede desplazarse sin ensanchar la página; se utilizan las variables del área de usuario. Los estilos secundarios de navegación se limitan a enlaces para no alterar botones de eliminación.

### `packages/Reda/RedaAlojamiento/resources/sass/main.scss` — Pasos del negocio
    `reda-negocio-pasos` adapta el menú y los formularios del plugin a los componentes `reda-publicacion*`, con selectores, logo y planes acordes a las variables compartidas. El menú es horizontal en móvil y tablet; se conservan las tarjetas, tablas y acciones propias de productos y servicios.

### `packages/Reda/RedaAlojamiento/resources/lang/es.json`
    Incluye las plantillas con `:nombre` para bienvenida, consentimiento KYC y contacto por WhatsApp; conserva una clave de error antigua con un texto genérico por compatibilidad. También contiene textos del panel, calificaciones, reseñas y navegación.

### `webpack.mix.js`
    Incorpora los scripts del panel, el perfil, las calificaciones de negocios, las reseñas, los favoritos y la publicación de alojamientos a la compilación del plugin.

## Nombre configurable del sitio

### `packages/Reda/RedaAlojamiento/resources/views/experiencia/experiencias/frontend/listado_productos_servicios.blade.php`
    Construye los mensajes de WhatsApp con el título del negocio y el nombre configurado mediante `siteName()`.

### `packages/Reda/RedaAlojamiento/resources/views/experiencia/experiencias/cartel_calificacion_pdf.blade.php`
    El cartel usa el logo configurado del sitio; si no existe usa el logo predeterminado y, si tampoco está disponible, muestra el nombre configurado.

### `packages/Reda/RedaAlojamiento/resources/js/vistas/frontend/kyc/formularioManualKyc.js`
    `abrirFormularioManualKyc()` incorpora el nombre configurado al consentimiento y escapa el texto antes de insertarlo.

### `packages/Reda/RedaAlojamiento/resources/js/vistas/frontend/kyc/peticionUsuarioKyc.js`
    Las respuestas de error usan un mensaje de servidor genérico cuando no hay detalle.

### `packages/Reda/RedaAlojamiento/resources/lang/es/messages.php`
    Mantiene la clave histórica de error con un texto genérico para llamadas existentes.

### Mensajes de error JavaScript existentes
    Los siguientes archivos conservan sus peticiones y claves de traducción; cuando falta una traducción muestran «Error en el servidor», sin un nombre de marca fijo:

    - `resources/js/general/mensajes.js`
    - `resources/js/general/iniciarChat.js`
    - `resources/js/general/ajax/obtenerConteoNoLeidos.js`
    - `resources/js/general/utilidades/listadoInfinito.js`
    - `resources/js/vistas/experiencia/formularioDePasosExperiencias.js`
    - `resources/js/vistas/experiencia/listadoCalificaciones.js`
    - `resources/js/vistas/experiencia/eliminarExperiencia.js`
    - `resources/js/vistas/experiencia/detalleCalificaciones.js`
    - `resources/js/vistas/experiencia/frontend/listadoProductosServicios.js`
    - `resources/js/vistas/experiencia/frontend/calificacionExperienciaFrontend.js`
    - `resources/js/vistas/experiencia/frontend/toggleFavoritoComercio.js`
    - `resources/js/vistas/experiencia/frontend/listadoExperiencias.js`
    - `resources/js/admin/vistas/disputa/configuracionDisputas.js`
    - `resources/js/admin/vistas/disputa/indexDisputas.js`
    - `resources/js/admin/vistas/experiencia/opcionesTipoDeNegocios.js`
    - `resources/js/admin/vistas/experiencia/configuracionPlanes.js`
    - `resources/js/admin/vistas/kyc/peticionAdminKyc.js`
    - `resources/js/admin/general/soporte_tecnico/showSoporteTecnico.js`

    Las rutas de esta lista son relativas a `packages/Reda/RedaAlojamiento`.

### `resources/views/home/home.blade.php` y `resources/lang/es.json`
    El texto de testimonios recibe el nombre configurado mediante el parámetro traducible `:nombre`.

## Presentación de pagos del usuario

### `packages/Reda/RedaAlojamiento/resources/js/vistas/dashboard/pagosUsuario.js`
    `organizarPagosUsuario()` separa los enlaces originales del recuadro de billetera y aplica las mismas clases `btn vbtn-outline-success` del botón de retiro, identificando la página activa. En el listado traslada el botón original de solicitud al recuadro y lo rotula «Retirar fondos» con separación del icono; conserva sus atributos, el modal y el aviso cuando no hay métodos de pago. En configuración no agrega un botón de retiro inexistente.

### `packages/Reda/RedaAlojamiento/resources/sass/main.scss`
    Las clases `reda-navegacion-pagos*` y `reda-billetera-pagos` adaptan la navegación y la billetera a escritorio y móvil; la página activa se distingue con un subrayado y los botones comparten color y bordes con los demás. Este es el archivo frontend realmente compilado por el proyecto.

### `packages/Reda/RedaAlojamiento/resources/views/general/main_footer.blade.php`
    Carga el script de pagos únicamente en las páginas originales `users/payout-list` y `users/payout`.

### `packages/Reda/RedaAlojamiento/resources/lang/es.json`
    Proporciona la etiqueta «Retirar fondos» para la interfaz del plugin.

### `webpack.mix.js`
    Incluye el script de pagos del dashboard en la compilación del plugin.

## Corrección del sistema principal: mapa de la búsqueda del home
Archivos del proyecto original modificados (fuera del plugin) para que el mapa de `search` se posicione en la ubicación buscada.

### `app/Http/Controllers/SearchController.php`
    En `index()` la dirección se envía a la geocodificación de Google con `urlencode()` (los acentos y las comas sin codificar, como en "Falcón", podían fallar). Si la geocodificación no devuelve resultados (clave de Google con restricción de referente, API no habilitada, cuota, etc.) se registra en `storage/logs/laravel.log` una advertencia "Geocodificación fallida en búsqueda [...]" con el estado y el mensaje de Google. En ese caso `$lat` y `$long` salen en 0 y el navegador completa el trabajo (ver `map-search.js`).

    `searchResult()` comprueba `!empty($json->results)` antes de leer las coordenadas: si la geocodificación del servidor devuelve algo que no es JSON, se usa la búsqueda por ciudad en lugar de lanzar un error.

## Corrección del sistema principal: textos de DataTables
### `app/helpers.php`
    `dataTableOptions()` incluye la opción `language` de DataTables con los textos traducidos mediante `__()` (procesando, cargando, menú de cantidad, sin resultados, tabla vacía, información, filtrado, búsqueda y paginación). Las traducciones viven en `packages/Reda/RedaAlojamiento/resources/lang/es.json`; en otros idiomas sin la clave se muestra el texto en inglés. Las tablas pueden sobrescribir cualquier valor pasando su propia opción a `dataTableOptions()`.

## Corrección del sistema principal: historial de transacciones
### `app/Http/Controllers/UserController.php`
    Se restaura `use App\DataTables\TransactionDataTable;`, que se perdió al reorganizar los `use` del archivo. Sin él, `users/transaction-history` devolvía un error 500 porque Laravel no podía resolver el parámetro `TransactionDataTable $dataTable` de `transactionHistory()`.

## Rediseño de la ficha de propiedad (estilo Airbnb)
Archivos del proyecto original modificados (fuera del plugin), llevados desde el trabajo hecho en `dev-app`, más los ajustes del plugin para que el modal de reserva siga funcionando.

### `resources/views/property/single.blade.php`
    Vista de la ficha (`properties/{slug}`) con el marcado del rediseño: galería (1 imagen grande y 4 pequeñas en escritorio, carrusel con scroll-snap en móvil), título con calificación, ubicación y capacidad, secciones del alojamiento unificadas (sin los bloques duplicados de escritorio y móvil), reseñas en tarjetas, mapa, anfitrión y alojamientos similares con las tarjetas del home. Los scripts finales y los modales de comodidades no cambian. Diferencias respecto a `dev-app` para no romper el plugin: (1) el sidebar mantiene `#booking-price` y `#booking-banner` (el precio está en `.sp-price-amount`), que usa `propiedad_detalle.js` para ocultar el bloque y llevar `#booking_form` al modal `#modalReservar`; (2) el botón «Guardar» está junto al título y no dentro de la tarjeta lateral, para que `reserve-injection.js` no trate esa tarjeta como una tarjeta de propiedad; (3) la tarjeta lateral es `.sp-booking-card` (no `.card`). Se conservan todos los identificadores del core (`booking_form`, `startDate`, `endDate`, `number_of_guests`, `daterange-btn`, `book_it`, `save_btn`, `price_table`, etc.).

### `public/css/style.css` y `public/css/style.min.css`
    Se agrega el apartado «SINGLE PROPERTY REDESIGN» de `dev-app` (líneas 1244–1830) con las clases `sp-*`, más un bloque «Ajustes de integración con el plugin» (fila del título con el botón Guardar y alineación de las filas que el plugin inyecta en el modal). Sigue sin incluirse el apartado «Search results». El `.min.css` se regenera con `clean-css`.

### `packages/Reda/RedaAlojamiento/resources/js/vistas/frontend/propiedad_detalle.js`
    Admite la tarjeta `.sp-booking-card` además de `.card` (`config.sidebarCardSelector`), lee el precio de `.sp-price-amount` (con respaldo al selector antiguo) y localiza la fila original de huéspedes con `.closest('.row, .sp-field-row')`; sin ese cambio el modal no mostraba Adultos/Niños con el marcado nuevo. En el rediseño agrega a la tarjeta de resumen un botón `.reda-resumen-reserva-cta` que reutiliza el mismo flujo de `#trigger-modal-reserva` (`ejecutarAperturaSegura()`), y cambia a «Ver reserva» cuando ya existe una reserva activa.

### `packages/Reda/RedaAlojamiento/resources/js/chat-injection.js`
    Reconoce la sección del anfitrión del rediseño (`.sp-full-section`): como ya está debajo del mapa no la reubica ni la envuelve; solo inyecta el botón «Enviar mensaje» en `.sp-host-info`. Con el diseño original conserva el comportamiento anterior.

### `packages/Reda/RedaAlojamiento/resources/sass/main.scss`
    El resumen de reserva toma el aspecto de la tarjeta lateral (`.sp-booking-card.reda-resumen-reserva-tarjeta`), estilo del botón de la tarjeta, ocultamiento del botón flotante en escritorio cuando existe el botón de la tarjeta (`:has()`) y ajuste del botón de chat dentro de `.sp-host-card`.

## Rediseño del home (estilo Airbnb)
Archivos del proyecto original modificados (fuera del plugin), llevados desde el trabajo hecho en `dev-app`.

### `resources/views/home/home.blade.php`
    Vista del home con el marcado simplificado: hero con formulario más compacto (icono de ubicación, campos en bloques `mb-3`, botón de búsqueda con icono), cards de alojamientos con el corazón de favoritos dentro de la imagen y pie con los iconos de huéspedes, dormitorios y baños, y testimonios sin la clase `card-1`. Se conservan los identificadores que usa `front.js` (`front-search-form`, `front-search-field`, `startDate`, `endDate`, `front-search-guests`, `daterange-btn`) y las secciones de scripts.

### `public/css/style.css` y `public/css/style.min.css`
    Iconos de ordenación de DataTables: se reemplazan los códigos de Glyphicons de `dataTables.bootstrap.min.css` por los equivalentes de Font Awesome 5 (`\f0dc` sin ordenar, `\f0de` ascendente, `\f0dd` descendente) y se oculta el PNG de `jquery.dataTables.min.css`, para que no se vean cuadros con "E156" y "E150".
    Se incorporan las líneas 1 a 1243 del `style.css` de `dev-app` (reglas marcadas `REDESIGN`): variables globales (`--primary-color`, `--radius-card`, sombras), hero con imagen de bordes inferiores redondeados y degradado, formulario del hero con bordes de 20px y campos tipo píldora, cards con borde suave y sombra, testimonios, botones, enlaces y pie de página. No se incluyen los apartados "Single property" ni "Search results" (rediseño de la ficha y de la búsqueda), ni el bloque de `common/head.blade.php` que inyecta `--primary-color` (los valores por defecto ya están en `:root`). El `.min.css` se generó con `clean-css` (la misma herramienta del `style.min.css` de `dev-app`) y no lo produce webpack.

### `resources/views/admin/api_credentials.blade.php`
    Los campos "Browser Key" y "GeoCode Key" muestran la clave en claro. Antes usaban `base64_encode()` y, como el controlador guarda el valor tal cual, cada guardado corrompía las claves de Google en el `.env` y en los ajustes `googleMap`.

### `public/js/map-search.js` y `public/js/map-search.min.js`
    Nueva función `centrarMapaEnUbicacion(map, ubicacion, alTerminar)`. Al cargar la página, si el servidor no entregó coordenadas (latitud y longitud en 0) y hay texto de ubicación, geocodifica en el navegador con `google.maps.Geocoder`, centra el mapa con el zoom habitual y solo después pide las propiedades con los límites del mapa. Si el navegador tampoco puede geocodificar, se mantiene el comportamiento anterior. Con coordenadas del servidor no cambia nada. El `.min.js` se versiona ya minificado (no lo genera webpack), por eso se editó a mano con la misma lógica.

## Plantillas de textos y mensaje de pago por transferencia

El permiso `manage_email_template` controla tanto la visibilidad del menú como todas las operaciones administrativas. «Mensaje al anfitrión» contiene dos grupos independientes: **Reserva inicial** (`mensaje_reserva`) y **Confirmación de pago** (`mensaje_anfitrion`). Las opciones se ordenan por `orden` e ID dentro de cada grupo; la primera se selecciona si el huésped no tiene una nota previa. Las plantillas ya existentes permanecen en confirmación. El nuevo grupo empieza vacío y, hasta que el administrador cree opciones, el huésped escribe su mensaje manualmente.

Un tercer grupo independiente, **Respuestas de mediación** (`mensaje_mediacion`), permite crear respuestas rápidas desde Plantillas → Textos con el mismo permiso administrativo. El chat del administrador o agente autorizado muestra las opciones compatibles con la reserva por `orden` e ID, pero comienza vacío: al elegir una respuesta, esta reemplaza inmediatamente el borrador sin pedir confirmación. Las variables reconocidas se sustituyen con datos persistidos; si falta un dato requerido, la opción no se muestra. Las respuestas son editables y se envían manualmente en texto plano. Si no existen opciones, el chat sigue admitiendo texto manual. Enter envía y Shift+Enter agrega una línea.

El editor guarda HTML, pero el huésped recibe y envía texto plano: se conservan saltos y viñetas, no los estilos visuales. Las variables son `{anfitrion}`, `{huesped}`, `{alojamiento}`, `{llegada}`, `{salida}`, `{adultos}`, `{ninos}`, `{total_personas}`, `{pais}` y `{metodo_pago}`. El total es la suma del mismo desglose de adultos y niños utilizado en el mensaje. El país y el método corresponden a los valores elegidos en la pantalla inicial y, en confirmación, a los datos guardados en sesión; si no existen se muestra «No seleccionado». En una solicitud sin selectores tampoco se reutilizan datos anteriores. Cuando el huésped modifica el texto, se considera personalizado y los cambios de selección no lo sobrescriben. Para una reserva existente se usa su desglose persistido; el helper preexistente considera a todos adultos si no existe dicho desglose. La nota admite hasta 10.000 caracteres.

En el grupo de reserva inicial, `{llegada}` y `{salida}` se muestran como `dd/mm/AAAA`, tanto si la sesión contiene fechas ISO como si usa el formato regional configurado. No se modifican las fechas de sesión ni de la reserva; el grupo de confirmación de pago conserva su formato anterior. Una fecha no reconocida se informa mediante el error habitual de carga de plantillas.

El formulario inicial `payments/book/{id?}` usa únicamente el grupo de reserva: su campo `message_to_host` se envía por el flujo habitual de creación o actualización de la reserva y aparece en el inbox como mensaje de reserva. La nota de transferencia usa el grupo de confirmación y genera un mensaje separado. `bookings.note` conserva hasta 191 caracteres para compatibilidad, y el texto íntegro se almacena en `mensajes_pagos` y `messages`. El chat ya no recibe ni enlaza los comprobantes; tampoco se reescribe el texto escrito por el huésped.

Por decisión del usuario, los comprobantes nuevos se guardan en la carpeta habitual `public/uploads/booking`, usando nombres aleatorios. El disco conserva el identificador anterior `comprobantes_privados` por compatibilidad interna, pero su ubicación predeterminada es pública y no garantiza confidencialidad: una URL conocida podría permitir acceso directo. El chat no presenta adjuntos ni enlaces de pago; la ruta administrativa exige `manage_bookings`, pero no protege la URL pública directa. El envío solo registra el comprobante y deja la reserva pendiente: no ejecuta ni verifica una transferencia bancaria.

El error informado en Vesta fue una restricción `open_basedir` sobre la antigua ubicación externa. Si la carga falla, el procesador registra la excepción y la propaga; el formulario muestra un aviso seguro o el primer error de validación y conserva la nota. Por seguridad del navegador, el comprobante debe seleccionarse nuevamente. El core puede enviar correos antes del cierre de la transacción; una reversión no puede deshacerlos y puede quedar un archivo huérfano. El reinicio ya no identifica archivos sin referencia por su nombre aleatorio en la carpeta compartida, para evitar borrar archivos ajenos.

**Históricos:** no se trasladaron archivos desde la anterior carpeta externa. Si algún entorno llegó a guardar comprobantes allí, no serán accesibles con esta configuración hasta trasladarlos de forma respaldada y verificada. Las entradas de limpieza pendientes con prefijo `reserva-privada:` se conservan para revisión manual y no se redirigen a la carpeta pública. El respaldo de desarrollo del 4 de diciembre a las 16:02 no contiene reservas ni mensajes de pago; no demuestra que otro entorno esté vacío ni que no existan archivos físicos.

- **packages/Reda/RedaAlojamiento/src/Services/ProcesadorTransferenciaPrivada.php**: pese a su nombre conservado por compatibilidad, `pay()` registra y propaga excepciones; `procesarComprobantes()` guarda imágenes en el disco configurado con nombres aleatorios y limpia cargas parciales si falla el almacenamiento.
- **packages/Reda/RedaAlojamiento/src/RedaAlojamientoServiceProvider.php** y **packages/Reda/RedaAlojamiento/src/Http/Controllers/General/PasarelaPagoController.php**: configuran la carpeta habitual y seleccionan el procesador tras validar el formulario. El proveedor sustituye también la antigua ruta predeterminada si está en caché, conservando configuraciones personalizadas.
- **app/Models/Bookings.php** y **packages/Reda/RedaAlojamiento/src/Helpers/helpers.php**: el accesor delega en el plugin; `reda_rutas_comprobantes_privados()` no entrega enlaces a usuarios comunes y genera rutas administrativas por reserva e índice.
- **packages/Reda/RedaAlojamiento/routes/web.php** y **packages/Reda/RedaAlojamiento/src/Http/Controllers/General/ComprobantePagoController.php**: `mostrar()` exige sesión y permiso de gestión de reservas por middleware, valida el nombre y sirve el archivo con cabeceras privadas. Los históricos pueden verse mediante esta ruta, pero la URL pública anterior sigue siendo un riesgo.
- **packages/Reda/RedaAlojamiento/src/Http/Controllers/General/RedaInboxController.php** y **packages/Reda/RedaAlojamiento/resources/views/users/messages.blade.php**: no consultan ni muestran los adjuntos de pago en el chat.
- **packages/Reda/RedaAlojamiento/src/Services/ReinicioReservacionesService.php** y **packages/Reda/RedaAlojamiento/src/Services/ReinicioMediacionesService.php**: encolan comprobantes identificados de la carpeta habitual y, si difiere, del disco personalizado; mantienen las protecciones de referencias, huellas y enlaces simbólicos y dejan para revisión las entradas privadas antiguas.
- **tests/Feature/ComprobantesPrivadosTest.php** y **tests/Feature/ReinicioReservacionesTest.php**: cubren la carga en el disco configurado, registro de fallos, ruta administrativa y conservación de archivos sin referencia; requieren ejecución en Vesta.

### Selección original de métodos de pago e históricos de demostración

Se retiró la selección ficticia y la configuración `REDA_PAGOS_DEMOSTRACION` ya no tiene efecto. El selector vuelve a presentar las pasarelas del núcleo habilitadas y disponibles; el formulario bancario muestra los datos de la configuración de la pasarela `directbanktransfer` en `gateways.data`. El respaldo anterior al reinicio `appvac_torbDev2-20261207-0529.sql` contenía tres reservas con subtipos históricos; el respaldo posterior `appvac_torbDev2-20261207-1133.sql` no contiene reservas ni mediaciones. La pasarela bancaria sigue activa con campos de cuenta e instrucciones presentes y la tabla independiente `banks` está vacía. No se modificaron datos durante esta revisión. Antes de recibir pagos, la administración debe comprobar que los datos de la pasarela sean correctos y autorizados. El núcleo solo ofrece pasarelas con módulo habilitado y registro activo, por lo que la disponibilidad de un método o integración debe verificarse en el backend.

Los pagos de demostración que se encontraran abiertos antes del cambio deben volver a seleccionar un método: el envío antiguo se redirige con un aviso, sin procesar el comprobante, y la nueva selección elimina el indicador de sesión anterior. Las reservas existentes conservan sus subtipos `reda_metodo_pago_demo` en `booking_details` y sus mensajes y comprobantes; no se crean nuevos subtipos. El detalle administrativo de desarrollo y las plantillas de mediación siguen interpretando esos históricos.

- **packages/Reda/RedaAlojamiento/config/reda-alojamiento.php**: mantiene la configuración del plugin sin la bandera de pagos ficticios.
- **packages/Reda/RedaAlojamiento/src/Http/Controllers/General/RedaPaymentController.php**: `createBooking()` descarta el marcador de demostración anterior y delega al controlador original. La ruta conserva su protección KYC.
- **packages/Reda/RedaAlojamiento/src/Http/Controllers/General/PasarelaPagoController.php**: `makePayment()` redirige las sesiones antiguas y valida el comprobante y la nota sin la casilla ficticia; `getAllData()` mantiene la transacción de reserva, mensaje y comprobantes sin crear subtipos.
- **packages/Reda/RedaAlojamiento/src/Services/PlantillasTextoService.php**: `opcionesPago()` usa la pasarela seleccionada; `datosReservaMediacion()` sigue reconociendo el subtipo histórico.
- **packages/Reda/RedaAlojamiento/resources/views/general/main_head.blade.php** y **packages/Reda/RedaAlojamiento/resources/views/general/main_footer.blade.php**: dejan visibles los datos bancarios originales y mantienen el aviso seguro de errores de carga.
- **packages/Reda/RedaAlojamiento/resources/js/vistas/pago/frontend/pagos.js**: conserva las opciones y datos del núcleo, las plantillas, validación de mensaje y comprobante, ajuste de altura y espera.
- **packages/Reda/RedaAlojamiento/resources/lang/es.json**: conserva las denominaciones históricas y añade el aviso de selección para sesiones antiguas.
- **tests/Feature/PagosDemostracionTest.php**: verifica la protección KYC, la redirección de sesiones antiguas y que la validación bancaria no exige la casilla retirada. Pendiente de ejecución en Vesta.

### `packages/Reda/RedaAlojamiento/database/migrations/2026_11_18_133000_crear_plantillas_y_mensajes_de_pago.php`
  `up()` crea las tablas auxiliares `plantillas_textos` y `mensajes_pagos`; sus campos son nulos salvo ID. `down()` impide la reversión si cualquiera contiene registros.

### `packages/Reda/RedaAlojamiento/src/Models/PlantillaTexto.php`
  Modelo de nombre, contenido HTML, contexto y orden de las opciones. Las constantes `CONTEXTO_RESERVA`, `CONTEXTO_PAGO`, `CONTEXTO_MEDIACION` y `CONTEXTO_SOLICITUD_INFORMACION` identifican los grupos sin cambiar tablas existentes.

### `packages/Reda/RedaAlojamiento/src/Models/MensajePago.php`
  Modelo del mensaje íntegro, reserva real, identificador del mensaje y nombres de comprobantes.

### `packages/Reda/RedaAlojamiento/src/Services/PlantillasTextoService.php`
  `opcionesPago($usarDatosPago)` verifica la reserva existente cuando corresponde, obtiene el desglose, suma adultos y niños para `{total_personas}` y filtra las plantillas según la pantalla. En reserva inicial usa `formatearFechaReserva()` para convertir las fechas válidas a `dd/mm/AAAA` sin alterar la sesión; el formato no reconocido produce un error explícito. Para confirmación obtiene el nombre del país y de la pasarela desde las selecciones guardadas en sesión y conserva las fechas originales; devuelve además el texto con las variables de pago para que el selector inicial pueda actualizarlas. `opcionesMediacion($reserva)` y `opcionesSolicitudInformacion($reserva)` aíslan sus respectivos contextos; `opcionesTextoPlano()` ordena por orden e ID, sustituye los marcadores reconocidos y omite cada plantilla que necesite algún dato ausente. `datosReservaMediacion()` consulta solo las variables requeridas: participantes y alojamiento de la reserva, fechas persistidas, desglose de `reserva_huespedes` o `booking_details`, país de pago de `booking_details` y pasarela o subtipo de demostración registrado. Si falta el desglose completo, usa el total persistido para `{total_personas}` sin inventar adultos o niños. Una reserva o relación eliminada lógicamente no aporta datos. `textoPlano()` elimina etiquetas conservando saltos y viñetas.

### `packages/Reda/RedaAlojamiento/src/Http/Controllers/Admin/PlantillaTextoController.php`
  `autorizar()` comprueba el permiso; `index()` valida el contexto, pagina diez opciones y permite seleccionar una; `guardar()` valida y persiste dentro del contexto elegido y limita a 10000 caracteres el texto plano de solicitud; `eliminar()` valida el contexto y elimina únicamente la opción de ese grupo.

### `packages/Reda/RedaAlojamiento/src/Http/Controllers/General/PlantillaPagoController.php`
  `opciones()` devuelve las opciones mediante la estructura JSON del plugin, sin caché; el parámetro `pantalla=confirmacion` selecciona las plantillas de pago y los datos de sesión; la pantalla inicial usa las de reserva. Informa y registra errores.

### `packages/Reda/RedaAlojamiento/src/Http/Controllers/General/PasarelaPagoController.php`
  `makePayment()` reconoce cualquier medio de confirmación manual con `isOfflineGateway()` (module.json `"offline": true`), bloquea un segundo comprobante si la reserva ya tiene un pago pendiente, valida con las reglas del procesador del medio (DirectBankTransfer conserva la regla de imagen y su procesador de comprobantes) y, cuando el controlador original devuelve un error, registra un aviso general y conserva la nota. `getAllData()` captura los identificadores y datos de sesión antes de invocar la pasarela original, que los elimina al finalizar. Limita la nota de compatibilidad a 191 caracteres, identifica de forma inequívoca la reserva con los identificadores capturados, bloquea la reserva existente con `lockForUpdate` para impedir envíos simultáneos y registra transaccionalmente el mensaje, los comprobantes y la trazabilidad en `manual_payments`. Si falla la transacción, borra los comprobantes guardados y restaura el contexto de la sesión para permitir volver al formulario; en caso de éxito conserva la limpieza original. Las pasarelas automáticas conservan el comportamiento original.

### `packages/Reda/RedaAlojamiento/src/Http/Controllers/General/ComprobantePagoController.php`
  `mostrar()` verifica la reserva, el índice y el nombre; la ruta exige administrador con permiso `manage_bookings` y entrega el archivo con cabeceras sin caché. La protección de esta ruta no impide acceder directamente a una URL pública conocida.

### `packages/Reda/RedaAlojamiento/resources/views/admin/plantillas/textos.blade.php`
  Vista adaptable con enlaces a cuatro grupos independientes, incluido «Solicitudes de información adicional», listado paginado, selección y edición de opciones y orden. También en respuestas y solicitudes de mediación presenta el mismo panel flotante de datos de reserva que en reserva y pago; el dato elegido aparece directamente en el texto y puede moverse o retirarse. En mediación indica que los textos se envían en texto plano y muestra el límite de solicitud.

### `packages/Reda/RedaAlojamiento/resources/js/admin/vistas/plantillas/textos.js`
  `iniciarEditor()` configura CKEditor con formato y estilos administrativos. `crearFicha()` crea una ficha legible con control de eliminación; `mostrarVariables()` transforma los marcadores reconocidos al cargar y `guardarVariables()` restituye los marcadores originales al obtener el contenido, sin guardar la «x» ni modificar el reemplazo del servidor. Al seleccionar un dato, `rangoAlFinal()` localiza el final del último bloque editable y `colocarVariable()` inserta allí la ficha; el selector se reinicia para permitir repetir el dato. `rangoEnPunto()` e `iniciarArrastre()` permiten moverla con ratón o tacto. `quitarVariable()` elimina la ficha elegida y conserva el historial de deshacer; la «x» también admite teclado. `moverPanel()` mantiene la ventana visible y permite moverla con su título o las flechas del teclado. El archivo conserva la confirmación de eliminación y espera al navegar o enviar. La misma transformación visual se habilita en los cuatro contextos.

### `packages/Reda/RedaAlojamiento/resources/js/admin/general/menus/menuLateralAdmin.js`
  `menuLateralAdmin()` transforma el acceso autorizado a correos en «Plantillas» con «Correos» y «Textos», conservando la URL original y el estado activo. Importa el SVG de documentos y utiliza la ruta del recurso generado por Laravel Mix como máscara, para heredar el color del enlace.

### `packages/Reda/RedaAlojamiento/resources/js/general/iconos/plantillas.svg`
  Ícono decorativo de documentos para el menú «Plantillas». Se integra mediante el JavaScript administrativo y se genera en `public/images` durante la compilación.

### `packages/Reda/RedaAlojamiento/resources/js/vistas/pago/frontend/pagos.js`
  `cargarPlantillas($campo, $boton)` consulta el grupo correspondiente con animación de espera para `message_to_host` en `#checkout-form` y para `note` en el formulario de transferencia. Elige la primera cuando el campo está vacío, conserva los textos recuperados o escritos mientras carga y permite volver al personalizado. Las opciones se recalculan al cambiar país o método de pago; solo se actualiza el campo si coincide con la opción seleccionada sin editar. Si falla la consulta muestra el error y deja disponible la escritura manual. `validarFormularioPago()` comprueba exclusivamente el comprobante y la longitud de la nota de transferencia; el formulario inicial conserva su validación original.
  `ajustarAlturaMensaje($campo)` adapta la altura de los mensajes de selección de pago y comprobante a su contenido tanto en móvil como en escritorio. Se recalcula al inicializar, cargar o cambiar la plantilla, editar el mensaje, cambiar país o método de pago, restaurar la página o cambiar el tamaño de pantalla; no altera el texto ni la validación.

### `packages/Reda/RedaAlojamiento/src/Http/Controllers/General/RedaInboxController.php`
  `index()` permite abrir una reserva autorizada aun sin mensajes y conserva el historial agrupado por propiedad y participante; una reserva ajena o inexistente devuelve 404. `index()` y `message()` no añaden información de comprobantes.

### `packages/Reda/RedaAlojamiento/resources/views/users/messages.blade.php`
  Muestra la nota escapada con saltos, sin enlaces a comprobantes de pago.

### `packages/Reda/RedaAlojamiento/routes/web.php`
  Registra las rutas administrativas, de opciones para el pago y de comprobantes autenticados; la ruta de plantillas de solicitud se limita a mediaciones identificadas y personal autorizado por el controlador.

### `packages/Reda/RedaAlojamiento/src/RedaAlojamientoServiceProvider.php`
  En `boot()` registra `DisputaHistorialObserver` sobre el modelo `Disputa`, además de los observadores y servicios existentes.

### `packages/Reda/RedaAlojamiento/resources/sass/admin/main.scss` y `packages/Reda/RedaAlojamiento/resources/sass/main.scss`
  Definen respectivamente la distribución adaptable del editor, el panel flotante compacto y las fichas de datos con su control de eliminación, la máscara del ícono de plantillas, el campo multilínea y los saltos del chat administrativo; y el ajuste de saltos y palabras del mensaje en inbox. El segundo es el SCSS frontend realmente compilado en este proyecto.

### `packages/Reda/RedaAlojamiento/resources/lang/es.json`
  Agrega los textos en español de la interfaz, el panel de datos de las plantillas, las respuestas de mediación, las plantillas de solicitud de información y los errores de plantillas y pago.

### `webpack.mix.js`
  Integra el nuevo JavaScript administrativo en la compilación del plugin. La migración, compilación y pruebas funcionales se realizan exclusivamente en Vesta.

## Información adicional en mediaciones

Solo el agente actualmente asignado puede crear solicitudes y reintentar los correos pendientes de su mediación. Una solicitud acepta demandante, demandado o ambos, texto, plazo entero positivo y hasta cinco complementos JPG, PNG, WebP o PDF de hasta 10 MB cada uno. Al guardar, el estado pasa a `Esperando respuesta` y el paso a `Solicitud de información adicional`. Las solicitudes ya vencidas no se reactivan; las que siguen vigentes reciben el plazo de la nueva solicitud. El destinatario puede responder varias veces mientras esté vigente, con texto, archivos o ambos; cada envío admite hasta cinco archivos de 10 MB cada uno y el estado continúa en espera.

Las rutas de los documentos se registran en tablas auxiliares; los archivos se almacenan en el disco `local`, bajo `storage/app/reda/mediaciones/informacion`, fuera de `storage/app/public`. Los complementos del agente son accesibles a los destinatarios de la solicitud; los documentos de respuesta solo a quien los cargó y al personal de soporte autorizado. La autorización se comprueba al descargar, y el plazo se verifica al abrir el formulario y nuevamente en la transacción de carga. El enlace por correo conduce al inbox después de autenticar al usuario. Se registra una alerta individual y un correo para el agente asignado en el momento de la carga.

El panel administrativo reemplaza la sección de archivos sueltos por tres vistas cronológicas: anfitrión, huésped y soporte técnico. Las dos primeras reúnen el relato inicial, los mensajes del participante en la misma reserva desde la apertura de la mediación y sus solicitudes/respuestas de información adicional con adjuntos; si el plazo vence sin respuesta se indica «No hubo respuesta». Por decisión del usuario, el chat de esa reserva se incluye desde la apertura aunque pueda contener conversación no relacionada. La vista de soporte reúne ambos historiales, solicitudes y respuestas, adjuntos, acciones registradas y transiciones de estado/paso, en páginas de diez eventos; cada archivo privado se entrega por una ruta autorizada.

La tabla auxiliar `eventos_mediacion` registra desde su instalación la creación y los cambios de estado, paso, asignación, prioridad, relato y documentos. También se registra el reintento de correos. La información histórica anterior no se puede reconstruir a partir del estado actual; el historial advierte ese límite en lugar de inventar fechas o pasos. Los mensajes del chat y las solicitudes/respuestas anteriores conservan sus marcas de tiempo originales.

El respaldo `appvac_torbDev2-20261202-0711.sql`, generado el 2 de diciembre de 2026, contiene una solicitud vencida con cuatro adjuntos y sin filas de respuesta; no contiene aún la bitácora de auditoría. La implementación no modificó el respaldo ni la base de datos. La migración de auditoría debe aplicarse antes de desplegar el observador.

Los correos pendientes se guardan en la base de datos y el agente asignado puede reintentarlos desde la tarjeta. El envío es síncrono; no hay reintento automático. Si el servidor falla después de enviar un correo pero antes de registrar su éxito, un reintento podría duplicarlo. El reinicio autorizado incluye solicitudes y respuestas en la transacción y encola los archivos privados para su eliminación segura.

### `packages/Reda/RedaAlojamiento/database/migrations/2026_12_01_180000_crear_respuestas_informacion_mediacion.php`
  `up()` crea la tabla auxiliar de respuestas con solicitud, usuario, texto y fechas y agrega `respuesta_id` nullable a la tabla auxiliar de archivos. `down()` impide la reversión si existen respuestas o archivos vinculados. Se requiere aplicar la migración antes de usar el código nuevo.

### `packages/Reda/RedaAlojamiento/database/migrations/2026_12_02_080000_crear_eventos_auditoria_mediacion.php`
  `up()` crea `eventos_mediacion`, tabla auxiliar con actor, acción, datos y fechas, sin alterar las tablas originales. `down()` conserva la tabla y aborta si ya hay eventos, para evitar perder auditoría.

### `packages/Reda/RedaAlojamiento/src/Models/Disputa/EventoMediacion.php`
  Modelo de los eventos de auditoría. Rechaza actualizaciones y eliminaciones Eloquent; el reinicio autorizado elimina los registros mediante la operación transaccional existente.

### `packages/Reda/RedaAlojamiento/src/Observers/DisputaHistorialObserver.php`
  Registra creación y cambios persistidos de estado, paso, asignación, prioridad, relatos y documentos de una disputa. Identifica soporte, participante o sistema y escribe en la misma transacción; si no puede guardar el evento, hace fallar también el cambio auditado.

### `packages/Reda/RedaAlojamiento/src/Services/HistorialMediacionService.php`
  `obtener()` compone las vistas administrativas; `obtenerPropio()` selecciona solo relato, mensajes y respuestas del participante identificado por el servidor, con enlaces de descarga del usuario, sin incluir solicitudes ni archivos de soporte o de la contraparte. `paginar()` ordena y entrega diez eventos. Los adjuntos iniciales combinan los registrados en la creación y los guardados posteriormente en la columna del participante, validando su ruta y sin duplicados. El historial administrativo no reconstruye transiciones anteriores a la bitácora.

### `packages/Reda/RedaAlojamiento/src/Services/EstadoSolicitudInformacionService.php`
  `filtrarDestinatario()` restringe los mensajes de solicitud al destinatario mediante la tabla de vínculos aunque falten metadatos. `adjuntar()` conserva el botón solo para solicitudes vigentes y llama a `adjuntarContenido()`, que incorpora archivos de solicitud y respuestas y archivos del destinatario, incluso vencido el plazo. En administración el contenido se limita a la mediación previamente autorizada. El servicio no sustituye la autorización de descarga.

### `packages/Reda/RedaAlojamiento/resources/views/disputa/disputas/informacion_privada_chat.blade.php`
  Vista compartida de contenido privado dentro de cada mensaje de solicitud: identifica al destinatario en administración y presenta complementos, respuestas, fechas y enlaces autorizados, con texto escapado y división de nombres largos. Los adjuntos antiguos sin respuesta vinculada se muestran separadamente.

### `packages/Reda/RedaAlojamiento/src/Models/Disputa/RespuestaInformacion.php`
  Modelo de cada respuesta privada y su vínculo a solicitud y usuario.

### `packages/Reda/RedaAlojamiento/resources/js/general/selectorAdjuntosInformacion.js`
  `crearSelectorAdjuntosInformacion()` comparte entre admin e inbox la selección acumulativa, validación de cantidad y tamaño, miniaturas de imágenes o PDF y eliminación individual; `agregarA()`, `cantidad()` y `limpiar()` preparan el envío y liberan las URL temporales.

### `packages/Reda/RedaAlojamiento/database/migrations/2026_11_09_100000_crear_solicitudes_informacion_mediaciones.php`
  `up()` crea las tablas de solicitudes, destinatarios, archivos y correos; sus columnas nuevas son nulas salvo las claves ID. `down()` se niega a revertir mientras existan registros y elimina solo tablas vacías.

### `packages/Reda/RedaAlojamiento/src/Models/Disputa/SolicitudInformacion.php`
  Modelo de solicitudes y conversión de `vence_en` a fecha.

### `packages/Reda/RedaAlojamiento/src/Models/Disputa/DestinatarioInformacion.php`
  Modelo de destinatarios y vínculo con el mensaje privado.

### `packages/Reda/RedaAlojamiento/src/Models/Disputa/ArchivoInformacion.php`
  Modelo de archivos complementarios y respuestas privadas.

### `packages/Reda/RedaAlojamiento/src/Models/Disputa/CorreoInformacion.php`
  Modelo de correos pendientes y enviados, incluyendo el usuario que originó una carga.

### `packages/Reda/RedaAlojamiento/src/Http/Controllers/Disputa/InformacionAdicionalController.php`
  `plantillas()` comprueba el rol y la asignación del agente antes de pasar la reserva vinculada a `opcionesSolicitudInformacion($reserva)`; el controlador y el servicio deben desplegarse en versiones compatibles, pues una llamada sin argumento produce error 500. Registra fallos de consulta. `crear()` valida roles, participantes y archivos, bloquea la disputa, renueva plazos vigentes y crea solicitud, mensajes y correos en una transacción; mantiene el estado «Esperando respuesta» y el paso de solicitud de información. `consultar()` y `cargar()` autorizan al destinatario y comprueban el plazo; se registran respuestas, archivos, alertas y correos. `historial()` autoriza al personal y delega la composición cronológica a `HistorialMediacionService`; `reintentar()` registra la acción y reprocesa los correos pendientes. `archivo()` y `archivoAdmin()` entregan documentos con autorización y cabeceras privadas.

### `packages/Reda/RedaAlojamiento/resources/views/emails/informacion_mediacion.blade.php`
  Correo para destinatarios de solicitudes o para el agente cuando recibe respuestas; usa el enlace autenticado o la vista de alertas y no incluye el texto privado de respuesta.

### `packages/Reda/RedaAlojamiento/resources/js/vistas/inbox/informacionAdicional.js`
  `abrirSolicitud()` consulta autorización y vencimiento, permite texto o archivos acumulativos y actualiza el chat tras responder; si falla la actualización, advierte que la respuesta ya fue enviada y se debe reabrir la conversación. `prepararVigencias()` retira el botón al vencer el plazo informado por el servidor en cargas iniciales o dinámicas; el servidor vuelve a validar cada envío. `restaurarChat()` recupera el modal de mediación al cerrar el formulario o el aviso de error, sin superponer ambos formularios. `renderizarRespuestas()` presenta respuestas propias y `mostrarError()` informa errores sin interpretar HTML. El enlace desde correo abre el mismo modal.

### `packages/Reda/RedaAlojamiento/resources/js/vistas/inbox/inbox.js`
  Importa el módulo de información adicional, notifica la sustitución dinámica de mensajes para inicializar sus plazos y evita abrir simultáneamente el aviso de privacidad al entrar desde un correo. `process()` selecciona el hilo por propiedad y participante en enlaces directos y abre en móvil el chat sin mensajes; al enviar actualiza la entrada agrupada y recarga únicamente si falta. `RedaActualizarChatInformacion()` recarga la conversación visible tras una respuesta y evita reemplazar otra si se cambió de reserva durante la petición. `aplicarDiseñoInbox()` localiza el panel a partir del título de Inbox, lo oculta, marca la página con las clases del área de usuario y añade el encabezado común. `actualizarVisibilidadReserva()` sincroniza la tarjeta con la apertura y carga del chat móvil; el controlador delegado descarta respuestas de selecciones anteriores y el de Enter conserva el envío al cambiar de conversación.

### `packages/Reda/RedaAlojamiento/resources/views/users/inbox.blade.php`
  Presenta las conversaciones, mensajes y detalles de reserva sin sustituir sus acciones; cada entrada expone la propiedad y el participante para seleccionar el hilo agrupado. Si la reserva abierta no tiene hilo, muestra una entrada temporal sin guardar mensajes. El panel de reserva comienza oculto en móvil y se conserva visible en escritorio con las clases de Bootstrap.

### `packages/Reda/RedaAlojamiento/resources/views/users/messages.blade.php`
  Presenta el contenido privado escapado generado en el servidor y «Responder solicitud» o «Agregar más información» únicamente cuando la solicitud sigue vigente para el destinatario autenticado. El envío con Enter lo gestiona `inbox.js`, sin cargar anticipadamente el script original dependiente de jQuery.

### `packages/Reda/RedaAlojamiento/resources/sass/main.scss` — Inbox
  Aplica el diseño del área de usuario al Inbox y separa la tarjeta de reserva del chat en móvil; su visibilidad la coordinan la vista y `inbox.js`.

### `packages/Reda/RedaAlojamiento/src/Http/Controllers/General/RedaInboxController.php`
  `index()` y `message()` aplican el filtro de destinatarios tanto a las consultas de conversación como a las actualizaciones de lectura y usan `EstadoSolicitudInformacionService::adjuntar()` para asociar las respuestas propias a sus mensajes.

### `packages/Reda/RedaAlojamiento/src/Http/Controllers/Disputa/MensajeController.php`
  `getMessages()` exige que el usuario participe en la reserva, restringe mensajes y lecturas al destinatario y añade el contenido privado propio y el estado de sus solicitudes mediante el servicio compartido.

### `packages/Reda/RedaAlojamiento/src/Http/Controllers/Admin/Disputa/MensajeController.php`
  `getMessages()` verifica el rol y acceso a la mediación, evita mezclar solicitudes privadas de otras mediaciones y no marca como leídos los avisos destinados a participantes. Adjunta el contenido privado agrupado por destinatario de la mediación autorizada y pasa la reserva a `opcionesMediacion($reserva)` para entregar respuestas rápidas con marcadores resueltos.

### `packages/Reda/RedaAlojamiento/src/Http/Controllers/Admin/Disputa/DisputaController.php`
  `obtenerDisputasPaginadas()` entrega la cantidad de correos pendientes y de solicitudes previas para habilitar «Solicitar más información», además de localizar mediaciones en el filtro de espera. Retira del listado los adjuntos que ahora se cargan en el historial autorizado.

### `packages/Reda/RedaAlojamiento/src/Http/Controllers/Disputa/DisputaController.php`
  `obtenerDisputasPaginadas()` filtra avisos ajenos del contador y reconoce el estado persistido en español. `historialPropio()` verifica que el usuario autenticado participe en la disputa y consulta exclusivamente sus contribuciones.

### `packages/Reda/RedaAlojamiento/resources/js/admin/vistas/disputa/indexDisputas.js`
  `abrirSolicitudInformacion()` construye el formulario con la etiqueta «Solicitud», la etiqueta «Si desea puede seleccionar un texto predefinido» vinculada al selector de plantillas con primera opción vacía y el campo editable, en ese orden, y usa el selector compartido de adjuntos; `cargarPlantillas()` consulta el contexto de solicitud con indicador de espera y reintento sin bloquear la escritura manual. Al elegir una plantilla se sustituye el borrador, que sigue editable y no se envía automáticamente; la altura del campo se adapta al texto seleccionado y puede cambiarse manualmente sin restablecerse al escribir. Seleccionar la opción vacía no borra el texto. El envío conserva el tratamiento del error 413. La acción «Solicitar más información» aparece al agente asignado cuando ya hubo una solicitud. `renderizarResumenMediacion()` coloca personas y conversación antes del historial, inicialmente abreviado con «Ver más/Ver menos». `cargarHistorialMediacion()` alterna las vistas de anfitrión, huésped y soporte, pagina diez eventos y conecta enlaces de imágenes y PDF al visor existente; otros formatos conservan el enlace original. `abrirMediaViewer()` abre el visor con cierre y navegación Atrás, restaura foco y posiciones de desplazamiento y suspende el observador móvil mientras está activo. `abrirMensajesMediacion()` carga respuestas rápidas, que sustituyen el borrador al seleccionarse sin enviarlo; `renderizarMensajes()` escapa el texto y conserva los saltos.
  El chat también inserta el contenido privado renderizado y autorizado por el servidor, identificado por destinatario.

### `packages/Reda/RedaAlojamiento/resources/js/vistas/disputa/disputas/indexDisputas.js`
  `renderizarMensajes()` incorpora el contenido privado autorizado y `RedaActualizarChatInformacion()` recarga el chat después de responder sin sustituir el de otra reserva seleccionada durante la petición.

### `packages/Reda/RedaAlojamiento/resources/lang/es.json`
  Incluye los textos de la respuesta privada, el destinatario de la solicitud y el aviso de fallo al refrescar el chat.

### `packages/Reda/RedaAlojamiento/resources/sass/admin/main.scss`
  `reda-texto-solicitud` conserva la apariencia del campo y permite redimensionarlo verticalmente sin la regla global `height: auto !important` de `.form-control`. Las clases `reda-adjunto-*` organizan las miniaturas administrativas; `reda-historial-texto` conserva saltos y `reda-historial-compacto` limita la altura del historial hasta expandirlo.

### `packages/Reda/RedaAlojamiento/resources/sass/main.scss`
  Las clases de adjuntos organizan las miniaturas del inbox en cuadrícula adaptable y `reda-respuesta-privada` conserva los saltos del texto. En `.reda-historial-propio-elementos`, los enlaces y botones de archivos heredan el tamaño del texto, se alinean a la izquierda y dividen nombres largos en varias líneas sin desbordar ni truncar.

### `tests/Feature/AdjuntosSolicitudInformacionTest.php`
  Verifica solicitudes, respuestas, privacidad, plazo, paginación y auditoría; incorpora aislamiento del chat para ambos destinatarios, solicitudes vencidas, contenido escapado, filtro sin metadatos y ámbito administrativo de mediación. Debe ejecutarse en Vesta en SQLite en memoria.

### `tests/Feature/RespuestasMediacionTest.php`
  Comprueba separación, orden, texto plano, sustitución de las diez variables de reserva, ausencia de datos y el valor cero en las plantillas de mediación. Debe ejecutarse en Vesta en SQLite en memoria.

### `tests/Feature/ReinicioReservacionesTest.php`
  Incluye el esquema mínimo de la tabla de eventos de mediación para comprobar el reinicio conjunto en SQLite en memoria.

### `packages/Reda/RedaAlojamiento/resources/js/vistas/disputa/disputas/indexDisputas.js`
  `renderizarResumenMediacion()` sitúa «Mi historial» después de las personas y la conversación en escritorio y móvil. `cargarHistorialPropio()` consulta páginas autorizadas, escapa texto y permite abrir imágenes y PDF en `abrirMediaViewer()`; no incluye contribuciones de la contraparte. El visor usa un estado temporal del navegador para que Atrás lo cierre, restaura el foco y las posiciones de desplazamiento y suspende el observador móvil hasta terminar el cierre. `renderizarMensajes()` escapa el contenido e inserta la acción de solicitud vigente, reutilizando el formulario y el control de plazo del inbox.

### `packages/Reda/RedaAlojamiento/resources/js/admin/vistas/alerta/indexAlertas.js`
  `renderizarAlertas()` escapa textos y datos de usuario antes de insertarlos en el HTML. Reconoce las alertas de verificación de identidad (tipo `kyc`): muestran el ícono de tarjeta de identidad, la etiqueta "Verificación de identidad" y el enlace "Revisar solicitud" a `/admin/reda/kyc?grupo=pendientes&buscar=<correo del usuario>`. Ese enlace reutiliza la clase `btn-ir-mediaciones`, por lo que, igual que "Ver mediación", marca la alerta como leída y muestra la animación de espera.

### `packages/Reda/RedaAlojamiento/src/Services/ReinicioMediacionesService.php`
  `reiniciar()` incluye las solicitudes y respuestas en el reinicio. Guarda en una cola durable las rutas privadas y elimina sus registros y mensajes inequívocos en la misma transacción que las mediaciones.

### `packages/Reda/RedaAlojamiento/src/Http/Controllers/Admin/Disputa/ReinicioMediacionesController.php`
  `reiniciar()` comunica el resultado exitoso con una advertencia si quedaron adjuntos pendientes de eliminar.

### `packages/Reda/RedaAlojamiento/routes/web.php`
  Declara rutas de consulta, carga y lectura autenticadas, acceso desde correo, historial administrativo, historial propio de cada participante, creación y reintento de correo.

### `packages/Reda/RedaAlojamiento/resources/lang/es.json`
  Agrega textos del flujo, validaciones, vencimiento, reintento y advertencia de conservación.

## Reinicio de mediaciones de prueba

Herramienta destructiva y deshabilitada por defecto. Solo se muestra y ejecuta con `REDA_REINICIO_MEDIACIONES=true`, `APP_ENV` igual a `local`, `development` o `dev`, sesión administrativa y rol ID 1. No cambiar `APP_ENV` global de un servidor para forzar el acceso. El administrador debe disponer de un respaldo reciente y coordinar una ventana sin usuarios ni procesos de mediación o chat; no existe bloqueo automático de las demás operaciones. No elimina correos ya entregados.

- **packages/Reda/RedaAlojamiento/database/migrations/2026_11_07_000000_crear_tablas_reinicio_mediaciones.php**
  `up()` crea las tablas auxiliares `mensajes_de_mediacion` y `adjuntos_mediacion_pendientes`; `down()` impide revertir mientras existan marcadores o adjuntos pendientes. La migración debe aplicarse antes de desplegar los controladores y el servicio de mensajes modificados.
- **packages/Reda/RedaAlojamiento/src/Models/Disputa/MensajeDeMediacion.php**
  Modelo del marcador inequívoco de origen de cada mensaje nuevo de mediación.
- **packages/Reda/RedaAlojamiento/src/Models/Disputa/AdjuntoMediacionPendiente.php**
  Modelo para rutas y huellas SHA-256 de archivos pendientes de eliminar tras confirmar la transacción.
- **packages/Reda/RedaAlojamiento/src/Services/ReinicioMediacionesService.php**
  `usuariosElegibles()` filtra cuentas inactivas, no borradas y con antecedentes de segundo aviso o restricción. `reiniciar()` usa un bloqueo de MySQL para impedir reinicios simultáneos, valida la selección y elimina transaccionalmente disputas, solicitudes, destinatarios, registros de archivos y correos de información adicional, alertas de los tres tipos de mediación, avisos y mensajes identificados. Reactiva solo las cuentas seleccionadas y conserva reservas, ajustes y mensajes históricos ambiguos. `normalizarRuta()` y `archivoSeguro()` limitan las rutas públicas y privadas y rechazan enlaces simbólicos. `encolarAdjunto()` guarda rutas y huellas SHA-256 en la tabla de pendientes, incluso si la verificación falla; `procesarAdjuntos()` elimina después del commit únicamente archivos con huella verificable, conserva los fallos y los registra. Los archivos sin huella requieren revisión manual: no se eliminan automáticamente. Si existe `disputas_respaldo`, se conservan los adjuntos públicos por precaución y se informa el número. El borrado de archivos no es atómico con la base de datos; durante mantenimiento un reinicio posterior reintenta los pendientes con huella.
- **packages/Reda/RedaAlojamiento/src/Http/Controllers/Admin/Disputa/ReinicioMediacionesController.php**
  `autorizar()` comprueba bandera, entorno y rol real en cada petición; `index()` presenta las cuentas elegibles y `reiniciar()` valida la frase exacta y selección, registra el resultado y devuelve el formato estándar. Cuando los datos fueron reiniciados pero hay adjuntos pendientes, responde éxito con una advertencia y el número de pendientes; no atribuye todos los fallos exclusivamente a permisos.
- **packages/Reda/RedaAlojamiento/resources/views/admin/disputa/reinicio_mediaciones.blade.php**
  Presenta advertencias sobre solicitudes y adjuntos, selección voluntaria de cuentas, confirmación textual y modal adaptable. El antecedente no prueba por sí solo el motivo de inactividad; no se ofrecen cuentas borradas lógicamente.
- **packages/Reda/RedaAlojamiento/resources/js/admin/vistas/disputa/reinicioMediaciones.js**
  `solicitarReinicio()` normaliza la petición AJAX; el manejador exige la frase, impide cerrar el modal durante la operación, muestra espera y presenta el resultado con los contadores de solicitudes y archivos pendientes. Tras un error se debe actualizar la página y revisar el registro antes de reintentar.
- **packages/Reda/RedaAlojamiento/src/Http/Controllers/Disputa/MensajeController.php** y **packages/Reda/RedaAlojamiento/src/Http/Controllers/Admin/Disputa/MensajeController.php**
  `store()` guarda el mensaje y el marcador dentro de la misma transacción; el observador sigue creando los metadatos de remitente. Esto identifica los mensajes futuros creados desde las pantallas de mediación, no el chat normal.
- **packages/Reda/RedaAlojamiento/src/Services/MediacionAlertaService.php**
  `enviarMensajeBuzon()` guarda transaccionalmente el aviso privado, sus metadatos y el marcador de mediación.
- **packages/Reda/RedaAlojamiento/config/reda-alojamiento.php**, **packages/Reda/RedaAlojamiento/routes/web.php** y **packages/Reda/RedaAlojamiento/resources/views/admin/general/main_footer.blade.php**
  Declaran la bandera, las dos rutas y los datos de disponibilidad para el menú. La verificación del controlador es independiente de la visibilidad.
- **packages/Reda/RedaAlojamiento/resources/js/admin/general/menus/menuLateralAdmin.js** y **packages/Reda/RedaAlojamiento/resources/js/admin/general/main.js**
  Insertan el submenú «Pruebas aplicación» cuando el servidor lo permite e incluyen el controlador de la pantalla en el bundle administrativo existente. Al desplegarlo, el menú desplaza solamente `.sidebar-wrapper` si el enlace «Reiniciar mediaciones» queda por debajo de su área visible; mantiene `aria-expanded` sincronizado.

## Reinicio conjunto de reservaciones de alojamiento y mediaciones

Es destructivo y utiliza la misma bandera, entorno y rol 1 del reinicio de mediaciones. Exige una frase distinta y una ventana sin usuarios, pagos, chat ni procesos automáticos; respalde tanto la base como los archivos antes de usarlo. No bloquea por sí mismo el resto de procesos. No revierte transferencias, pagos externos ni correos. La sincronización iCal puede volver a bloquear fechas. No afecta las reservaciones de negocios.

- **packages/Reda/RedaAlojamiento/src/Services/ReinicioReservacionesService.php**
  `reiniciar()` se ejecuta en la transacción y bloqueo del servicio de mediaciones. Elimina reservas de alojamiento y consultas, mensajes de alojamiento y sus metadatos, detalles, huéspedes, fechas bancarias, reseñas vinculadas, pagos, penalizaciones y retiros; pone a cero todas las billeteras. Elimina filas de fechas bloqueadas, incluidas las manuales y externas: también se pierden sus precios y restricciones, pero se conservan las fechas disponibles. Al eliminar en vez de marcar disponible se evita convertir un precio bloqueado en cero en una tarifa reservable. Conserva propiedades y reservaciones de negocios. `agregarComprobantes()` identifica listas JSON y nombres históricos; `agregarComprobantesHuerfanos()` inspecciona el directorio sin seguir enlaces y añade nombres con el patrón del cargador. `comprobanteEnUso()` protege referencias nuevas al reintentar la cola. No identifica ni elimina otros archivos huérfanos. Si existe `payment_logs`, no presente en el respaldo revisado, aborta hasta estudiar su estructura.
- **packages/Reda/RedaAlojamiento/src/Services/ReinicioMediacionesService.php**
  `reiniciar()` acepta una operación adicional que se ejecuta dentro de su transacción y bloqueo, antes de procesar la cola tras el commit. `encolarComprobante()` y `validarNombreComprobante()` limitan los comprobantes a nombres individuales; `archivoSeguro()` comprueba su ruta y rechaza enlaces simbólicos. La cola conserva archivos sin huella o cuya eliminación falle y el resultado informa los pendientes. El reinicio solo de mediaciones conserva su comportamiento anterior.
- **packages/Reda/RedaAlojamiento/src/Http/Controllers/Admin/Disputa/ReinicioMediacionesController.php**
  `indexReservaciones()` y `reiniciarReservaciones()` ofrecen la variante conjunta; `procesar()` verifica la autorización y la frase, ejecuta ambas operaciones y limpia la caché de disponibilidad. La selección de cuentas a reactivar sigue siendo voluntaria.
- **packages/Reda/RedaAlojamiento/routes/web.php** y **packages/Reda/RedaAlojamiento/resources/views/admin/general/main_footer.blade.php**
  Registran las rutas GET y POST de la nueva opción y exponen su dirección al menú administrativo.
- **packages/Reda/RedaAlojamiento/resources/views/admin/disputa/reinicio_mediaciones.blade.php**
  La misma vista muestra advertencias y una frase de confirmación específicas para el reinicio conjunto; conserva la selección de cuentas y el modal existente.
- **packages/Reda/RedaAlojamiento/resources/js/admin/general/menus/menuLateralAdmin.js**
  Inserta «Reiniciar reservaciones y mediaciones» junto a «Reiniciar mediaciones», bajo la misma condición de acceso y con desplazamiento de la barra lateral.
- **packages/Reda/RedaAlojamiento/resources/js/admin/vistas/disputa/reinicioMediaciones.js**
  Reutiliza el formulario y la espera para ambas opciones, lee la frase de la vista y muestra los contadores adicionales y los adjuntos pendientes.
- **packages/Reda/RedaAlojamiento/resources/lang/es.json**
  Contiene las nuevas advertencias, confirmaciones, mensajes y contadores en español.
- **tests/Feature/ReinicioReservacionesTest.php**
  Pruebas aisladas con SQLite en memoria para el alcance acordado, rutas de comprobantes inválidas, referencias vigentes y detección de `payment_logs`. No sustituyen pruebas integrales en un entorno de desarrollo y no se han ejecutado.
- **packages/Reda/RedaAlojamiento/resources/lang/es.json**
  Incluye los textos nuevos del modal, las advertencias y los resultados. Para el selector de pasos de mediaciones incluye su etiqueta, el mensaje para pasos no disponibles y los mensajes de la transición a revisión.

## Pagos de confirmación manual (Modules/Gateway) y Pago Móvil

Arquitectura: un medio de pago es de confirmación manual cuando su `module.json` declara `"offline": true`. `isOfflineGateway($alias)` (helper de Gateway, respaldado por `GatewayModule::isOffline()`) es el único punto de reconocimiento; ningún archivo compara alias fijos. Cada addon (DirectBankTransfer, PagoMovil y los futuros BinanceUsdt y TransferenciaBancaria) conserva su alias, su `Processor`, `View`, `Response`, configuración y datos; la infraestructura común vive en `Modules/Gateway` y no depende del plugin (una prueba lo comprueba). Flujo: checkout → `gateway.pay` (vista del addon) → `PasarelaPagoController::makePayment` (valida con las reglas del procesador, bloquea duplicados) → `{Medio}Processor::pay()` → `PaymentController::store/update` con el alias real → registro en `manual_payments` → aprobación en el admin (`updateBookingStatus`). Ningún pago manual se acepta ni acredita la billetera del anfitrión antes de la aprobación administrativa.

### Modules/Gateway (infraestructura común, nombres en inglés por convención del módulo)
- **Modules/Gateway/Contracts/ManualPaymentContext.php** Describe el cobro (monto, divisa de origen y conversión a la divisa del medio) sin depender de reservas; hoy lo implementa `BookingPaymentContext` y el checkout de planes de negocios aportará el suyo.
- **Modules/Gateway/Contracts/ManualPaymentProcessorInterface.php** Contrato de los procesadores manuales: alias y reglas de validación del formulario.
- **Modules/Gateway/Processor/ManualPaymentProcessor.php** Base abstracta del procesador: comprueba que el medio esté activo, calcula el monto esperado en el servidor, guarda los comprobantes y devuelve una respuesta pendiente. Cada addon define alias, clase de respuesta y datos del destinatario.
- **Modules/Gateway/Response/ManualPaymentResponse.php** Base abstracta de la respuesta (siempre `pending`); expone `payload()` con la trazabilidad.
- **Modules/Gateway/Views/ManualPaymentView.php** Base abstracta de la vista de pago: lee la configuración en el servidor, calcula la tarjeta del monto y delega datos propios al addon (`extraViewData`).
- **Modules/Gateway/Entities/ManualPayment.php** Modelo de `manual_payments` con relación polimórfica `payable` (reserva hoy; planes de negocios a futuro) y estados `pending`, `approved` y `rejected`.
- **Modules/Gateway/Services/ManualPayments/AmountConverter.php** Convierte con `Common::convert_currency` y las tasas de Ajustes > Divisas (sin tasas propias), valida que la divisa esté activa y formatea montos (miles con punto, decimales con coma).
- **Modules/Gateway/Services/ManualPayments/ReceiptStorage.php** Reglas y almacenamiento de comprobantes (JPG, JPEG, PNG, WEBP y PDF por MIME real, máximo 3 archivos de 5 MB), con nombre aleatorio en el disco `comprobantes_privados` y limpieza si algo falla. El máximo de 3 evita desbordar `bookings.attachment` (varchar 191).
- **Modules/Gateway/Services/ManualPayments/PaymentRecorder.php** Registra y actualiza la trazabilidad; si `manual_payments` aún no existe, no interrumpe los pagos.
- **Modules/Gateway/Services/ManualPayments/PendingPaymentGuard.php** Determina si una reserva ya tiene un pago manual pendiente (evita comprobantes duplicados; reconoce reservas anteriores por su adjunto).
- **Modules/Gateway/Services/ManualPayments/BookingPaymentContext.php** Contexto de reserva construido desde la sesión de pago, con la misma ruta de conversión que usa el sistema al guardar la reserva; el cliente nunca envía el monto.
- **Modules/Gateway/Database/Migrations/2026_12_08_100000_create_manual_payments_table.php** Crea `manual_payments` (todas las columnas, salvo el id, aceptan nulos).
- **Modules/Gateway/Database/Migrations/2026_12_08_100100_deduplicate_bank_dates.php** Limpieza idempotente de filas exactamente duplicadas de `bank_dates`.
- **Modules/Gateway/Resources/views/manual/layout.blade.php** y **partials/** (`amount-card`, `receipt-fields`, `booking-summary`) Pantalla de pago común (conserva `#payment-form`, `attachment[]`, `note` y `#payment-form-submit` que usa `pagos.js`). **admin-detail.blade.php** es el detalle administrativo genérico: monto esperado, tasa, destinatario registrado y comprobantes (PDF incluido).

### Addon Modules/PagoMovil (alias `pagomovil`, `offline: true`)
- **Modules/PagoMovil/module.json, composer.json, Config/config.php** Identidad del addon, catálogo de bancos venezolanos (código BCV de 4 dígitos + nombre) y límites de las imágenes. Para añadir un banco se agrega a `banks`.
- **Modules/PagoMovil/Routes/web.php** Rutas `admin/pagomovil/edit` y `store` con `guest:admin` y el permiso `payment_settings` (el de Ajustes > Métodos de pago).
- **Modules/PagoMovil/Http/Controllers/PagoMovilController.php** Modal de configuración y guardado: nombre, teléfono, documento (texto), banco (catálogo), titular opcional, divisa (select de las divisas activas; se guarda el id), estado, QR y logo (previsualizar, sustituir y eliminar). Valida todo en el servidor; las imágenes se validan por contenido y se guardan con nombre aleatorio en `public/uploads/pagomovil`.
- **Modules/PagoMovil/Entities/PagoMovil.php, Scope/PagoMovilScope.php** Configuración sobre la fila `gateways` con alias `pagomovil`.
- **Modules/PagoMovil/Processor/PagoMovilProcessor.php, Response/PagoMovilResponse.php, Views/PagoMovilView.php** Identidad propia del medio sobre las bases de Gateway; el destinatario sale siempre de la configuración del servidor.
- **Modules/PagoMovil/Resources/views/pay.blade.php** Tarjeta del destinatario (logo o alterno, banco, teléfono y documento con botón Copiar, titular solo si existe, QR ampliable), tarjeta del monto en bolívares, comprobante y mensaje. **partial/form.blade.php** es el formulario administrativo. **Resources/assets/logo.svg** es el logo por defecto.

### Addon Modules/BinanceUsdt (alias `binanceusdt`, `offline: true`, divisa fija USD)
Segundo medio manual, independiente y con su propio directorio, sobre las mismas bases de Gateway; no se modificó la lógica general del núcleo.
- **Modules/BinanceUsdt/module.json, composer.json, Config/config.php** Identidad, nombre predeterminado «Binance - USDT», divisa fija `USD` (`currency_code`; no se vincula a Bs ni la elige el administrador) y límites del QR.
- **Modules/BinanceUsdt/Routes/web.php** Rutas `admin/binanceusdt/edit` y `store` con `guest:admin` y permiso `payment_settings`.
- **Modules/BinanceUsdt/Http/Controllers/BinanceUsdtController.php** Modal de configuración y guardado: nombre (obligatorio), correo de Binance, ID de Binance, enlace de pago (obligatorio, solo `https://`, para que el botón no apunte a `javascript:` ni `data:`), QR opcional (vista previa, sustitución, eliminación) y estado. Avisa en el formulario si USD no está activa en Ajustes > Divisas.
- **Modules/BinanceUsdt/Entities/BinanceUsdt.php, Scope/BinanceUsdtScope.php, Processor/BinanceUsdtProcessor.php, Response/BinanceUsdtResponse.php, Views/BinanceUsdtView.php** Identidad propia; el procesador y la vista sobrescriben `resolveCurrency()` para usar USD y calculan el monto en el servidor con la tasa de Ajustes > Divisas. El destinatario sale siempre de la configuración del servidor; el enlace se vuelve a comprobar (https) antes de mostrarse.
- **Modules/BinanceUsdt/Resources/views/pay.blade.php** Tarjeta del destinatario con el botón «Pagar en Binance» (nueva pestaña o app de Binance, `rel="noopener noreferrer"`), correo e ID con botón Copiar, bloque del QR solo si existe, tarjeta del monto en USD, comprobante y mensaje. **partial/form.blade.php** es el formulario administrativo.
- **packages/Reda/RedaAlojamiento/database/migrations/2026_12_08_130000_crear_pasarela_binance_usdt.php** Inserta la fila `binanceusdt` en `gateways` (inactiva); idempotente.
- **Cambios en Gateway:** `AmountConverter::activeCurrencyByCode()`; `ManualPaymentProcessor::resolveCurrency()` y `ManualPaymentView::resolveCurrency()` (por defecto usan `currency_id`, así Pago Móvil no cambia); nuevo `Services/ManualPayments/AdminImageStorage.php` (reemplazo, conservación, eliminación y URL de imágenes del administrador), que ahora usan también Pago Móvil y Binance.
- **Estilos:** `.reda-pm-boton-pago` y `.reda-pm-destinatario__logo--binance` en `resources/sass/main.scss`; el resto reutiliza los estilos y el JavaScript de Pago Móvil.

### Plugin REDA
- **packages/Reda/RedaAlojamiento/src/Http/Controllers/General/PasarelaPagoController.php** Generalizado a cualquier medio manual: bloquea un segundo comprobante (comprobación previa y con `lockForUpdate` dentro de la transacción), valida con las reglas de cada procesador (DirectBankTransfer conserva la regla `image`), registra el mensaje al anfitrión y la trazabilidad, y borra los archivos si la transacción falla.
- **packages/Reda/RedaAlojamiento/database/migrations/2026_12_08_120000_crear_pasarela_pago_movil.php** Inserta la fila inicial `pagomovil` en `gateways` (inactiva); idempotente.
- **packages/Reda/RedaAlojamiento/resources/js/vistas/pago/frontend/pagosManuales.js** Botones "Copiar" de los datos del destinatario (se incluye desde `pagos.js`).
- **packages/Reda/RedaAlojamiento/resources/js/admin/vistas/pagos_manuales/formularioPagoManual.js** Vista previa y eliminación de imágenes en el formulario administrativo (se incluye desde `admin/general/main.js`).
- **resources/sass/main.scss** (`.reda-pago-manual`, `.reda-pm-*`) y **resources/sass/admin/main.scss** (`.reda-pm-archivo`, `.reda-pm-admin-comprobante`) aportan el diseño de escritorio y móvil.

### Modificaciones del núcleo para pagos manuales (delimitadas con INICIO/FIN PLUGIN REDA)
- **Modules/Gateway/Entities/GatewayModule.php** Nuevo `isOffline()` y `paymentGateways()` ya no falla si un módulo activo no tiene fila en `gateways` (antes rompía el checkout completo).
- **Modules/Gateway/Http/helper.php** Nuevo `isOfflineGateway($alias)`: reconocimiento central basado en `module.json`.
- **Modules/Gateway/Providers/GatewayServiceProvider.php** Define el disco `comprobantes_privados` si el proyecto no lo configuró (misma carpeta `public/uploads/booking`).
- **app/Http/Controllers/PaymentController.php** `store()` y `update()`: la comparación fija `'directbanktransfer'` pasa a `isOfflineGateway()`, así cada medio conserva su alias y mantiene estado pendiente, bloqueo de fechas y ausencia de acreditación. `update()` notifica al administrador en todo pago manual (antes solo en reservas instantáneas). Nuevo `registerBankDates()`: `bank_dates` se escribía dentro del bucle y generaba N(N+1)/2 filas duplicadas. En `update()` se corrigió además `BookingDetails::where(['id' => ...])`, que actualizaba una fila ajena en lugar de la del país de la reserva.
- **app/Http/Controllers/Admin/BookingsController.php** `details()` ya no falla sin fila DirectBankTransfer; `updateBookingStatus()` marca el pago manual como aprobado o rechazado.
- **resources/views/admin/bookings/detail.blade.php** Bloque genérico (`@includeFirst`) para cualquier pago manual distinto de DirectBankTransfer, cuyo bloque original no cambia.
- **app/Http/Controllers/BookingController.php** y **resources/views/trips/active.blade.php** `requestPayment` y el enlace "Make Payment" no permiten otro pago si ya existe uno pendiente de confirmación; un pago manual pendiente se muestra como Processing.
- **modules_statuses.json** Entrada `PagoMovil` desactivada hasta activarla desde Addons.

## Modificaciones en Archivos del Core (Originales)
*Excepciones delimitadas con comentarios de Inicio/Fin para el plugin REDA.*

### Controladores (Admin)
- **app/Http/Controllers/Admin/SettingsController.php**
  Se modificó el método `email` para permitir el guardado manual del campo `email_status`. La lógica original dependía del éxito de un envío de prueba; con este cambio, se respeta la selección manual del administrador ("Active"/"Inactive") permitiendo la persistencia del sistema de correos incluso si la validación automática falla temporalmente.

### Controladores (General)
- **app/Http/Controllers/EmailController.php**
  Se inyectaron logs de depuración en el método `welcome_email` para rastrear la configuración de SMTP y el estado del envío. Se actualizó el método `sendPhpEmail` para redirigir errores y confirmaciones al log de Laravel en lugar de imprimirlos en pantalla (`echo`), mejorando la estabilidad de las respuestas AJAX.

### Vistas (Admin)
- **packages/Reda/RedaAlojamiento/resources/views/admin/experiencia/tipos_de_negocios/opciones_tipos_de_negocios.blade.php**
  Vista administrativa para consultar, agregar, editar y eliminar tipos de negocios. Conserva su tabla para escritorio, sus tarjetas móviles y el modal `#modal-category`; el archivo `resources/sass/admin/main.scss` aplica espaciado y bordes suaves aislados a esta pantalla y al modal. Usa el mensaje de ayuda del identificador desde las traducciones JSON, explicando que los espacios se convierten en guiones bajos y que no se permiten acentos ni caracteres especiales. También mantiene el título del listado, el botón de alta y el título inicial del modal con la terminología «tipo de negocio», y exporta `RedaAlojamientoJson` para los textos dinámicos.
- **packages/Reda/RedaAlojamiento/resources/views/admin/experiencia/configuracion_planes.blade.php**
  Vista administrativa para configurar los requisitos de planes destacados y administrar los planes de negocio. Su presentación recibe espaciado lateral y padding adaptable desde `resources/sass/admin/main.scss`, con paneles ligeramente redondeados y estilos limitados a esta pantalla; la vista y su lógica JavaScript permanecen sin cambios.
- **resources/views/admin/settings/email.blade.php**
  Inyección de un campo `select` para la columna `email_status`. Esta modificación habilita la interfaz de usuario para que el administrador pueda forzar el estado del sistema de correos desde el panel de configuración de email.

### Traducciones (Admin)
- **packages/Reda/RedaAlojamiento/resources/lang/es.json**
  Contiene las etiquetas y mensajes en español para la gestión administrativa de tipos de negocios, incluyendo los títulos de alta/edición, confirmación de eliminación y notificaciones exitosas. La vista Blade y su JavaScript consumen estas cadenas mediante `__()` y `window.RedaAlojamientoJson`, sin depender de las antiguas traducciones PHP de «categoría».

### Configuración
- **config/mail.php**
  Se añadió la opción `verify_peer` al transport `smtp` vinculada a la variable de entorno `MAIL_VERIFY_PEER`. Esta modificación permite desactivar opcionalmente la verificación de certificados SSL/TLS desde el archivo `.env`, facilitando la conexión a servidores SMTP con certificados compartidos o discrepancias de nombre de host (CN).

## Alojamientos (Hospedajes)

### Acciones del anfitrión y detalles de reserva

En Mis listados se omiten los botones de reserva. En el inicio se identifican las propiedades propias por ID o slug mediante `getActiveBookingPropertyIds()`; en el detalle individual el pie del plugin comunica la pertenencia a partir de la propiedad ya cargada. El botón flotante y el acceso por `#reservar` no se habilitan para el dueño. Si falla la consulta de propiedades en tarjetas, se informa el error y no se inyectan botones para el usuario autenticado. La verificación en el detalle se corrige para leer `respuesta.properties` sin alterar la lista blanca del huésped.

En Alojamientos → Reservaciones, cada fila ofrece «Ver reserva» para esa reserva concreta, incluso si hay varias para la misma propiedad. El único cambio de la vista original `resources/views/booking/my_bookings.blade.php` agrega los atributos `data-reda-reserva-id` y `data-reda-propiedad-id`: son necesarios porque las filas sin enlace de recibo no identifican la reserva de forma fiable. El servidor exige que el `host_id` coincida con el usuario y que el identificador de propiedad coincida con la reserva; mantiene el filtro de eliminadas de Eloquent. Sin `reserva_id`, la consulta sigue restringida al huésped de la reserva. Ambos participantes reciben el nombre del huésped y ven el mismo modal: «Huésped» con icono y «Personas» con el desglose de adultos y niños.

El modal también muestra el estado traducido y el teléfono de la contraparte: el huésped ve el del anfitrión registrado en la reserva y el anfitrión ve el del huésped de la reserva seleccionada. El servidor solo entrega el teléfono tras verificar el acceso a la reserva. Prefiere el número internacional guardado y utiliza el nacional si no hay uno completo; un prefijo aislado no es un teléfono. Si el usuario está eliminado o no tiene número, se indica «No disponible».

- **packages/Reda/RedaAlojamiento/resources/js/reserve-injection.js:** `fetchActiveBookings()` consulta la lista de propiedades propias y reservas vigentes; `addReserveButton()` omite propiedades propias, usa el identificador de la fila en Reservaciones y coloca la acción de viajes en su contenedor compartido cuando existe; `notificarErrorConsulta()` informa fallos. La consulta del huésped conserva la prioridad de vigencia.
- **packages/Reda/RedaAlojamiento/resources/js/vistas/frontend/propiedad_detalle.js:** `setupUI()` conserva el resumen sin crear el botón flotante del dueño; `init()` no registra el acceso de reserva para ese caso. `checkActiveBookingStatus()` y `ejecutarAperturaSegura()` leen el mapa correcto de reservas.
- **packages/Reda/RedaAlojamiento/resources/js/vistas/frontend/verDetalleReservaModal.js:** `obtenerDetallesReserva()` envía opcionalmente el ID de la reserva; `mostrarModalDetalle()` incorpora el huésped, estado y teléfono mediante texto escapado, presenta el desglose como «Personas» y alinea los iconos con `fa-fw`.
- **packages/Reda/RedaAlojamiento/src/Http/Controllers/General/RedaBookingController.php:** `getActiveBookingPropertyIds()` agrega el mapa de propiedades propias; `getBookingDetails()` distingue la consulta del huésped de la reserva seleccionada por el anfitrión, autoriza esta última por reserva, propiedad y anfitrión y entrega el nombre del huésped, estado y teléfono de la contraparte.
- **packages/Reda/RedaAlojamiento/resources/views/general/main_footer.blade.php:** expone `RedaPropiedadEsPropia` únicamente en el detalle de propiedad usando el objeto ya cargado y el usuario autenticado.
- **packages/Reda/RedaAlojamiento/resources/lang/es.json:** incluye «Personas», etiquetas de teléfono y el aviso de fallo al consultar propiedades y reservas.
- **tests/Feature/DetalleReservaAnfitrionTest.php:** verifica selección exacta, restricciones de acceso, estado, teléfono de la contraparte, ausencia de número y propiedades propias. Pendiente de ejecución en Vesta.

### JavaScript (Vistas)
- **packages/Reda/RedaAlojamiento/resources/js/vistas/frontend/propiedad_detalle.js**
  `mostrarResumenReserva()` utiliza el precio formateado ya presente en `#booking-banner` y el último valor del selector original de huéspedes para insertar en la tarjeta lateral un resumen de tarifa base por noche y capacidad máxima. No duplica controles ni añade consultas; si falta el precio o la tarjeta registra el error y no genera el resumen, y si la capacidad no es válida registra el error y omite ese dato. Advierte que fechas y cargos pueden cambiar el precio; no presenta un total ni datos de una reserva existente. El botón flotante y el traslado del formulario al modal conservan su comportamiento.
  En `prepararModalReserva()`, ambos calendarios usan `disableMobile: true` para mantener el calendario de Flatpickr también en celular. Así, cuando no hay fechas ocupadas, no se sustituye el calendario de llegada por el selector nativo, que carece de `calendarContainer` y provocaba un error en `onReady` antes de abrir el formulario. La selección de fechas ocupadas y las reglas de salida no cambian.
  Gestiona el sistema de reserva en modal y botones flotantes para la vista de detalle de propiedad (property.single). Su método `normalizarTarjetaAnfitrion()` añade clases del plugin a la tarjeta resumen superior y a la imagen del anfitrión para conservar el avatar cuadrado en móvil. También oculta el sidebar original, inyecta el botón flotante con animación y maneja la apertura del modal mediante el hash `#reservar`. Incluye una verificación proactiva de reservas activas para prevenir duplicidades. Antes de abrir el formulario consulta los intervalos ocupados; `prepararModalReserva()` busca desde hoy el primer día libre y posiciona allí el calendario, permitiendo reservar el mismo día cuando esté disponible. Los rangos reservados siguen bloqueados al avanzar por meses posteriores, y las salidas se validan para impedir cruces entre estancias, conservando el día de checkout como límite válido. Los campos visibles usan el formato de Flatpickr, mientras que los inputs originales `#startDate` y `#endDate` reciben fechas ISO (`Y-m-d`) para evitar interpretaciones ambiguas por la preferencia regional de `setDateForDb()`. El checkout inicia vacío y `limpiarEstadoPrecios()` oculta los avisos y resultados heredados hasta contar con una estancia completa. `vigilarRespuestasPrecio()` compara las fechas de cada respuesta AJAX del core con las fechas actualmente elegidas: descarta el estado obsoleto si aún no hay salida y vuelve a solicitar el cálculo cuando la respuesta corresponde a una selección anterior. Esto corrige los avisos residuales de rangos iniciales, pero no sustituye la disponibilidad persistida del core. La auditoría encontró bloqueos residuales de propiedad 3 (31/10–20/11 y 21/11) vinculados por fechas y marcas de tiempo a los bookings 54 y 59 borrados lógicamente, y un bloqueo de propiedad 1 (12/11/2026) coincidente con el booking 65 eliminado lógicamente. El usuario confirmó en respaldos posteriores que las 22 fechas de propiedad 3 y la fecha 12/11 de propiedad 1 quedaron en estado `Available`. No se deben borrar bloqueos solo por solapamiento: `property_dates` no almacena el ID del booking. Las noches 26–29/11 de propiedad 3 vinculadas al booking 73 vigente y las fechas futuras de reservas activas permanecen bloqueadas. Si la consulta de disponibilidad falla, `notificarErrorFechasOcupadas()` informa al usuario y no abre el formulario. `restablecerEnvioAlRegresar()` escucha `pageshow` y, si el navegador restaura la página desde BFCache (`event.persisted`), habilita `#save_btn` y oculta su `.spinner`, preservando las fechas y los demás datos del formulario que el navegador restauró.
  **Actualización Desglose Huéspedes (Airbnb-style):** Oculta el selector `#number_of_guests` original dentro de la modal e inyecta dos selectores dinámicos para "Adulto(s)" y "Niño(s)". Sincroniza dinámicamente las opciones para respetar la capacidad máxima (`accommodates`), actualiza `#number_of_guests` con el total y gatilla el recálculo de precios y tarifas en tiempo real.

- **packages/Reda/RedaAlojamiento/resources/sass/main.scss**
  Estiliza la tarjeta informativa de tarifa base y capacidad con clases propias, adaptables a la columna de escritorio y al ancho disponible en celular. En la vista móvil de detalle de propiedad, mantiene el avatar de la tarjeta resumen superior cuadrado de 90 × 90 px con `object-fit: cover`. Las reglas se limitan a las clases que `propiedad_detalle.js` añade por JavaScript a esa tarjeta y a la imagen del anfitrión. También da un fondo gris, texto atenuado y cursor no disponible a los días ocupados que Flatpickr deshabilita en la modal de reservas. Las clases temporales `reda-exito-mediacion` y `reda-error-mediacion` aumentan el mensaje del resultado de la solicitud; la primera también aumenta el título de éxito. Las alertas de error de la franja de mensajes del usuario, incluido el aviso de cuenta restringida del panel, tienen relleno interior, texto alineado a la izquierda y separación del botón de cierre.

- **packages/Reda/RedaAlojamiento/resources/lang/es.json**
  Contiene los textos del resumen informativo de reserva, incluidas la tarifa base, la capacidad en singular y plural y la advertencia de variación del precio.

- **packages/Reda/RedaAlojamiento/resources/js/vistas/frontend/desgloseHuespedes.js**
  Script encargado de actualizar dinámicamente y de forma no invasiva todas las vistas de la aplicación donde se muestra el conteo de huéspedes, sustituyendo etiquetas monolíticas ("X Guests") por el desglose detallado "X Adulto(s), Y Niño(s)":
  1. `/payments/book/{id}`: Actualiza la tarjeta de resumen e inyecta los campos ocultos `adultos` y `ninos` en `#checkout-form`.
  2. `/booking/requested`: Consulta vía AJAX a `huespedes-info` mediante el código de reserva y actualiza encabezados y resúmenes.
  3. `/booking/{id}`: Consulta vía AJAX y actualiza el detalle para el anfitrión.
  4. `/admin/bookings/detail/{id}`: Actualiza el renglón de noches y huéspedes en el panel de administración.
  5. `/my-bookings`: Enriquece el indicador de camas y huéspedes en las tarjetas de listado de viajes.

- **packages/Reda/RedaAlojamiento/resources/js/vistas/frontend/verDetalleReservaModal.js**
  Script para abrir el modal con los detalles de una reserva activa del usuario. Se actualizó para mostrar en el renglón de "Huéspedes" el desglose detallado de adultos y niños recuperado desde `RedaBookingController@getBookingDetails`.

- **packages/Reda/RedaAlojamiento/resources/js/vistas/frontend/busquedaPropiedades.js**
  Gestiona el control y selección de fechas en el formulario de búsqueda de propiedades (`#front-search-form`) en la vista principal (Home) y en el buscador de propiedades. Desactiva y neutraliza de forma segura la inicialización de `daterangepicker` del core para evitar que sobreescriba y sincronice involuntariamente las fechas de check-in y check-out con el mismo valor. Oculta el contenedor `#daterange-btn` e inyecta dinámicamente nuevos campos de fecha independientes (`#new_startDate`, `#new_endDate`) controlados por la librería **Flatpickr** con localización en español. Sincroniza en tiempo real los valores seleccionados con los campos originales (`#startDate`, `#endDate`) para que el envío del formulario procese correctamente los parámetros de búsqueda hacia `/search`.

### Vistas (Usuario/Frontend y Admin)
- **packages/Reda/RedaAlojamiento/resources/views/general/modal_reservar.blade.php**
  Define la estructura HTML de la modal de reservación del plugin RedaAlojamiento. Carga e integra la librería de calendarios Flatpickr (CSS/JS) desde CDN, inyecta estilos Airbnb-style para los nuevos campos de selección de fechas (Llegada y Salida) y para el desglose de huéspedes (Adultos y Niños), y oculta quirúrgicamente los selectores de rango y de huéspedes originales del core para evitar conflictos.

- **packages/Reda/RedaAlojamiento/resources/views/general/main_footer.blade.php**
  Archivo maestro del pie de página del usuario. Se actualizó para inyectar en `window.RedaSessionHuespedes` los valores de sesión de adultos y niños, y cargar el script `desgloseHuespedes.min.js`.

- **packages/Reda/RedaAlojamiento/resources/views/admin/general/main_footer.blade.php**
  Archivo maestro del pie de página del administrador. Se actualizó para cargar `desgloseHuespedes.min.js`.

### Base de Datos y Modelos
- **packages/Reda/RedaAlojamiento/database/migrations/2026_09_25_000000_crear_tabla_reserva_huespedes.php**
  Migración (no ejecutada en local) que define la tabla auxiliar `reserva_huespedes` con claves `id`, `reserva_id`, `adultos`, `ninos` y marcas de tiempo, cumpliendo con la nomenclatura en español y valores nulos por directriz REDA.

- **packages/Reda/RedaAlojamiento/src/Models/Reserva/ReservaHuesped.php**
  Modelo Eloquent para la tabla auxiliar `reserva_huespedes`. Ofrece relación con `App\Models\Bookings` y atributo calculado `total_huespedes`.

### Observadores y Helpers
- **packages/Reda/RedaAlojamiento/src/Observers/ReservaObserver.php**
  Observador registrado en `RedaAlojamientoServiceProvider` para el modelo original `App\Models\Bookings`. Al crearse una reserva (`created`), intercepta los valores de adultos y niños asegurados en sesión o en la petición y los persiste tanto en la tabla original `booking_details` (`field = 'adultos'`, `field = 'ninos'`) como en la tabla auxiliar `reserva_huespedes` (si está migrada). Los atributos de `BookingDetails` se asignan explícitamente porque el modelo original no permite asignación masiva; un fallo se registra en el log de Laravel.

- **packages/Reda/RedaAlojamiento/src/Helpers/helpers.php**
  Se incorporó la función helper `reda_obtener_desglose_huespedes($booking)`. Implementa una jerarquía de consulta: primero `reserva_huespedes`, luego `booking_details` y como fallback retrocompatible para reservas antiguas asigna el total de `guest` a Adultos y `0` a Niños. Retorna array asociativo con `adultos`, `ninos`, `total` y `texto` formateado.

### Controladores
- **packages/Reda/RedaAlojamiento/src/Http/Controllers/General/RedaPaymentController.php**
  Controlador extendido para gestionar el flujo de pagos y redirecciones de reserva. Asegura que los datos de la reserva se mantengan persistentes durante el proceso de login y valida si el usuario ya posee una reservación vigente antes de permitir el acceso al formulario de reserva, redirigiendo con alertas personalizadas si es necesario. Se actualizó para asegurar en sesión `payment_adultos` y `payment_ninos`.

- **packages/Reda/RedaAlojamiento/src/Http/Controllers/General/RedaBookingController.php**
  Controlador para consultas de reservas. Se enriqueció `getBookingDetails` para retornar `adultos`, `ninos` y `huespedes_desglose`. Se incorporó el método `getHuespedesInfo` que devuelve el desglose de huéspedes por `booking_id` o `code` para consumo de las vistas AJAX. El método `obtenerFechasOcupadas($idPropiedad)` combina las reservas `Accepted`, `Pending`, `Processing` y `processing` con salida futura y los días desde hoy de `property_dates` con estado `Not available` de esa propiedad. Las reservas se representan como noches `[llegada, salida)` y cada fecha bloqueada ocupa su propia noche; el checkout de una estancia puede coincidir con una noche bloqueada posterior. Se preservan los bloqueos persistidos aun si no existe una reserva coincidente porque pueden ser manuales o importados. El calendario existente usa los intervalos para impedir llegadas y estancias que crucen noches ocupadas. El cálculo de precios original también verifica `property_dates`, sin que este cambio modifique datos.

### Rutas
- **packages/Reda/RedaAlojamiento/routes/web.php**
  La ruta autenticada `GET /reda/bookings/fechas-ocupadas/{idPropiedad}` dirige a `RedaBookingController@obtenerFechasOcupadas` y entrega al calendario del detalle de propiedad los intervalos de noches ocupadas. `POST /admin/reda/disputas/poner-en-revision` dirige a `DisputaController@ponerEnRevision` bajo el grupo administrativo existente.

- **packages/Reda/RedaAlojamiento/resources/lang/es.json**
  Incluye los textos de respuesta del endpoint de disponibilidad y el mensaje mostrado cuando no se pueden consultar las fechas; en ese caso el modal de reserva permanece cerrado.

## Mediaciones (Disputas)
... (resto del archivo)

- **packages/Reda/RedaAlojamiento/resources/views/admin/disputa/index.blade.php**
  Vista de administración para el listado y gestión de mediaciones (Disputas). Permite visualizar y filtrar casos, seguir su progreso y acceder al chat, cuyo selector de respuestas rápidas y campo multilínea permiten editar el mensaje antes de enviarlo.

### JavaScript (Vistas)
- **packages/Reda/RedaAlojamiento/resources/js/vistas/disputa/disputas/indexDisputas.js**
  Controlador de la vista de índice de disputas (Mediaciones). Este archivo gestiona la lógica del dashboard de mediaciones, incluyendo la carga paginada por estados, la renderización de la lista de casos, la línea de tiempo de progreso, el visor de medios (imágenes/PDF) y el chat específico de la mediación. `generarTimelineHtml()` identifica los pasos por su valor español persistido o por su etiqueta traducida, manteniendo compatibilidad con valores existentes. Se eliminó una línea textual ajena al código dentro de `getFullUrl()` que impedía compilar el archivo.

### JavaScript (Administración)
- **packages/Reda/RedaAlojamiento/resources/js/admin/vistas/experiencia/opcionesTipoDeNegocios.js**
  Gestiona el alta, edición y eliminación de tipos de negocios en la vista administrativa. Utiliza las traducciones JSON para el título del modal, la confirmación de borrado y las notificaciones de resultado; los mensajes exitosos de crear y editar se muestran como «Tipo de negocio guardado correctamente», y el borrado como «Tipo de negocio eliminado correctamente». Traduce el mensaje legado de elemento inexistente al término actual sin cambiar rutas, nombres internos ni datos.

- **packages/Reda/RedaAlojamiento/resources/js/admin/vistas/disputa/indexDisputas.js**
  Controlador de administración para el panel de mediaciones (Disputas). Este archivo gestiona la lógica del dashboard de mediaciones para el administrador, permitiendo filtrar por estados, visualizar el progreso en la línea de tiempo, gestionar mensajes entre las partes y visualizar documentos adjuntos (fotos/PDFs). Identifica el paso por su valor español o etiqueta traducida y sincroniza la línea de tiempo tras asignar o tomar una mediación.

- **packages/Reda/RedaAlojamiento/resources/js/general/ocultarConsultas.js**
  Script responsable de ocultar dinámicamente las consultas (Inquiries) y reservaciones sin pago asociado en las vistas de "Mis Viajes" y "Mis Reservas". Utiliza un MutationObserver optimizado con técnicas de *debouncing* y banderas de control para evitar ciclos infinitos de retroalimentación con otros scripts. Implementa una lógica de emparejamiento multicapa (ID, Código, Nombre y Fechas) contra una lista blanca obtenida del servidor para garantizar que solo se muestren registros con pagos legítimos.

- **packages/Reda/RedaAlojamiento/resources/js/general/reserve-injection.js**
  Script encargado de inyectar o actualizar el botón de "Reservar" / "Ver reserva" en las tarjetas de inmuebles de toda la aplicación (Home, Detalle de Propiedad y Mis Viajes). Utiliza una lógica centralizada basada en una "Lista Blanca" proporcionada por el servidor, asegurando consistencia absoluta entre las tres vistas. Implementa una jerarquía de decisión donde la vigencia de la fecha tiene prioridad máxima, permitiendo revertir botones a "Reservar" si la estancia ya concluyó. Incluye protecciones contra recursividad infinita mediante *debouncing*.

- **packages/Reda/RedaAlojamiento/resources/js/general/mensajes.js**
  Script de integración general para funcionalidades de mediación. Este archivo se encarga de inyectar la lógica de mediación en vistas preexistentes del proyecto principal, como el Inbox (chat general) y la barra lateral de detalles de reservación. Permite verificar disputas, solicitar nuevas mediaciones y enriquecer el chat original con información del plugin Reda. `renderizarMensajesEnriquecidosInbox()` escapa el mensaje como texto y conserva sus saltos. `guardarMediacionReda()` conserva el `mensaje_usuario` recibido en errores HTTP, incluido el 403 de acciones restringidas. En `configurarEventosModal()` el resultado de la solicitud reemplaza el contenido del modal de espera sin ejecutar antes su cierre diferido; la notificación permanece abierta hasta que el usuario la cierre. Se aplica `reda-exito-mediacion` o `reda-error-mediacion` para ampliar el texto del resultado y ambas se retiran al cerrar el modal compartido. Si no está disponible `notificar()`, se oculta la espera y se usa una alerta alternativa.

- **packages/Reda/RedaAlojamiento/resources/js/general/menus/menuLateralUsuario.js**
  Script para la gestión y reestructuración del menú lateral y dashboard del usuario. Inyecta opciones del plugin en escritorio y móvil, añade la tarjeta de «Negocios», conserva los submenús y el contador de mediaciones y marca el menú original para el diseño compartido. `identificarMenusUsuario()` identifica el destino activo en el móvil y abre sus grupos superiores sin sustituir sus enlaces.

- **packages/Reda/RedaAlojamiento/resources/js/general/menus/menuPrincipal.js**
  Script para inyectar y gestionar el menú principal REDA en el navbar. Agrega accesos rápidos a Alojamientos, Comercios y Mensajes (Inbox) con contador dinámico de notificaciones no leídas obtenido mediante la función AJAX estandarizada.

- **packages/Reda/RedaAlojamiento/resources/js/general/iconos/notificacionesSvg.js**
  Ícono SVG para la campana de notificaciones. Diseño de campana convencional con forma de pera, ajustado en dimensiones y grosor de trazo para mantener la consistencia visual con los íconos de Alojamientos y Comercios del menú principal.

### JavaScript (AJAX)
- **packages/Reda/RedaAlojamiento/resources/js/general/ajax/obtenerConteoNoLeidos.js**
  Función AJAX para obtener el número de mensajes no leídos del usuario autenticado. Implementa el patrón de Promesas, maneja animaciones de espera mediante notificaciones.js y procesa errores siguiendo la estructura estandarizada de REDA.

- **packages/Reda/RedaAlojamiento/resources/js/general/menus/obtenerConteoViajes.js**
  Función AJAX para obtener el conteo de reservaciones activas (viajes) del usuario. Sigue la estructura de promesas y manejo de errores del plugin REDA para alimentar dinámicamente el dashboard.

### JavaScript (Vistas)
- **packages/Reda/RedaAlojamiento/resources/js/vistas/frontend/verDetalleReservaModal.js**
  Script encargado de gestionar la apertura y renderizado del modal de detalles de reservación. Intercepta los clics en los botones de "Ver reserva", solicita la información detallada al servidor mediante AJAX y construye dinámicamente un modal con estética de Airbnb. Incluye lógica de manejo de errores robusta con notificaciones traducidas.

- **packages/Reda/RedaAlojamiento/resources/js/general/reserve-injection.js**
  Script responsable de inyectar dinámicamente el botón de "Reservar" o "Ver reserva" en las tarjetas de inmuebles de la aplicación. Implementa lógica para detectar el `propertyId` y `slug`, verifica si el usuario está autenticado y consulta si existe una reserva activa para cambiar el texto proactivamente. En el caso de "Ver reserva", configura el botón para abrir un modal detallado en lugar de realizar una redirección.

### Controladores
- **packages/Reda/RedaAlojamiento/src/Http/Controllers/Disputa/DisputaController.php**
  Controlador para la gestión de mediaciones (disputas). Maneja la lógica de negocio para crear, verificar y listar mediaciones. Incluye validaciones de estado de reserva para permitir mediaciones solo en reservaciones formales y no en simples consultas. `obtenerDisputasPaginadas()` filtra revisión tanto por el valor español persistido como por el traducido.

- **packages/Reda/RedaAlojamiento/src/Http/Controllers/Disputa/MensajeController.php**
  Controlador de mensajería de mediaciones. `getMessages($booking_id)` carga el historial compartido y filtra los mensajes de administrador con destinatario individual para que solo los reciba ese usuario; los mensajes grupales (`receiver_id = 0`) siguen visibles para ambos participantes. La actualización de lectura aplica el mismo filtro. `store(Request $request)` valida y almacena mensajes de los participantes.

- **packages/Reda/RedaAlojamiento/src/Http/Controllers/General/RedaBookingController.php**
  Controlador para gestiones relacionadas con las reservaciones dentro del ecosistema REDA. Proporciona métodos para verificar el estado de las reservas de un usuario, como la obtención de IDs de inmuebles con reservas activas y la recuperación de detalles completos (foto, ubicación, fechas, costos) para su visualización en componentes interactivos del frontend.

- **packages/Reda/RedaAlojamiento/src/Http/Controllers/General/ChatController.php**
  Controlador encargado de gestionar el inicio de conversaciones directas entre huéspedes y anfitriones desde la vista de propiedad. Implementa la lógica para buscar una conversación existente o crear un nuevo registro de tipo `Inquiry` (Consulta) en la tabla de reservaciones (`bookings`). Este estado permite que las consultas iniciales se mantengan separadas de las reservaciones reales en los listados de viajes y reservas del sistema.


## Mensajería (Inbox)

### Vistas
- **packages/Reda/RedaAlojamiento/resources/views/users/inbox.blade.php**
  Vista Blade principal para el Inbox unificado del plugin Reda. Define la interfaz de mensajería con sidebar de avatares duales (propiedad y participantes), contenedor de mensajes enriquecidos e indicadores visuales (badges) para mensajes pendientes de leer. Maneja de forma segura participantes ausentes y mensajes sin reserva relacionada, evitando acceder a relaciones inexistentes en el sidebar. Incluye modales de seguridad desacoplados del flujo de contenido principal para prevenir rupturas del contexto de apilamiento (stacking context): `modalAdvertenciaMensajeReda` (al detectar datos sensibles en el envío) y `modalAdvertenciaPrivacidadReda` (aviso preventivo al cargar la vista con control de persistencia en `sessionStorage`), además del overlay para ampliación de fotos (`reda-chat-zoom-overlay`).
- **packages/Reda/RedaAlojamiento/resources/views/users/messages.blade.php**
  Subvista Blade que estructura la conversación activa y el pie de entrada de mensajes (`.message-footer`). Presenta las burbujas enriquecidas con roles, nombres y horas, y un pie interactivo simétrico compuesto por el campo de texto `.cht_msg` y el botón circular `.send-btn` con ícono de avioncito de papel (`fa-paper-plane`), perfectamente centrados verticalmente y alineados mediante Flexbox.

### JavaScript (Vistas y General)
- **packages/Reda/RedaAlojamiento/resources/js/vistas/inbox/inbox.js**
  Controlador Javascript para la vista de Inbox personalizada. Gestiona la sincronización inmediata de la conversación activa detectando el parámetro `?id=...` en la URL para evitar retardos o llamadas artificiales a clics, carga dinámica de conversaciones mediante AJAX, envío de mensajes, navegación estilo WhatsApp en móviles, neutralización de conflictos y manejo dinámico de contadores de mensajes no leídos. Reubica dinámicamente los modales de seguridad como hijos directos de `body` (`.appendTo('body')`) para asegurar que el `modal-backdrop` de Bootstrap 4 nunca los eclipse, e implementa limpieza forzada de backdrops residuales en eventos `hidden.bs.modal`.
- **packages/Reda/RedaAlojamiento/resources/js/general/mensajes.js**
  Script de integración para mediaciones y mensajería. Gestiona la caja de mediación en `#booking`, modales de disputas y desplazamiento suave (`scrollIntoView`) en el sidebar sin interferir con la renderización inicial del servidor. Al enviar una solicitud, convierte la espera en el resultado sin cerrarla previamente, evitando que el cierre diferido oculte el mensaje de error o éxito.
- **packages/Reda/RedaAlojamiento/resources/js/general/notificaciones.js**
  Módulo de notificaciones globales y animaciones de espera (`RedaNotificaciones`). Incorpora protección en `ocultar()` ante transiciones activas de apertura (`_isTransitioning`), garantizando que la ocultación se complete y se purguen backdrops huérfanos sin afectar modales interactivos abiertos en la vista.
- **packages/Reda/RedaAlojamiento/resources/js/chat-injection.js**
  Script de chat encargado de reubicar la sección "Sobre el anfitrión" debajo del mapa en la vista de propiedad (`property.single`) e inyectar el botón interactivo "Enviar mensaje". Inicia la conversación con `iniciarChat`, gestiona el estado de espera y redirige limpiamente al Inbox unificado (`/inbox?id=...`), excluyendo observadores de mutación innecesarios en la ruta de Inbox. El ajuste visual de la tarjeta resumen superior pertenece a `propiedad_detalle.js`.

### Controladores
- **packages/Reda/RedaAlojamiento/src/Http/Controllers/General/RedaInboxController.php**
  Controlador para la mensajería unificada. Gestiona el historial de chat enriquecido, procesamiento de respuestas con virtualización de datos y obtención del conteo de mensajes no leídos. Filtra los mensajes administrativos privados por `receiver_id` al construir la lista del Inbox y el historial, y aplica el mismo criterio antes de marcar mensajes como leídos; mantiene visibles los mensajes grupales (`receiver_id = 0`). Omite del sidebar los mensajes cuya reserva ya no está relacionada y selecciona como conversación inicial una reserva ya cargada y vigente, tolerando registros huérfanos que pueden quedar tras eliminaciones manuales.

## Verificación de Correo (Signup y Login)

### Controladores
- **packages/Reda/RedaAlojamiento/src/Http/Controllers/General/RedaUsuarioController.php**
  Controlador que extiende de `App\Http\Controllers\UserController` para desacoplar el flujo de registro y confirmación de correo de los archivos del core. Sobrescribe `create` para registrar al usuario, enviar el correo de verificación vía `welcome_email` e interrumpir el inicio de sesión automático, mostrando la notificación de registro exitoso sin activar el modal de correo pendiente. Sobrescribe `confirmEmail` para permitir la activación de la cuenta desde el enlace del correo sin requerir una sesión activa previa, activando el estado en `users`, actualizando `users_verification.email = 'yes'` y redirigiendo a login con el modal de confirmación exitosa.

- **packages/Reda/RedaAlojamiento/src/Http/Controllers/General/RedaLoginController.php**
  Controlador que extiende de `App\Http\Controllers\LoginController` para proteger el acceso al sistema. Sobrescribe `authenticate` para comprobar las credenciales del usuario; si la contraseña es correcta pero `users_verification.email` no es 'yes', bloquea el inicio de sesión y redirige a la vista de login con la variable flash `correo_no_verificado` para desplegar el modal interactivo de aviso y corrección de correo.

- **packages/Reda/RedaAlojamiento/src/Http/Controllers/General/VerificacionCorreoController.php**
  Controlador encargado de la verificación, actualización y reenvío del correo de confirmación de cuenta:
  - `actualizarCorreoYReenviar(Request $request, EmailController $emailController)`: Valida la cuenta existente y no verificada (`users_verification.email != 'yes'`), comprueba la disponibilidad del nuevo correo, actualiza `users.email`, purga tokens previos en `password_resets` y reenvía el correo de confirmación con `welcome_email`.
  - `reenviarCorreoVerificacion(Request $request, EmailController $emailController)`: Endpoint `POST reda/usuarios/reenviar-correo-verificacion` que permite reenviar el correo de verificación sin modificar la dirección registrada. Valida el formato del correo, busca la cuenta en la tabla `users` (devolviendo 404 pedagógico si no existe aún), confirma que la cuenta no esté validada previamente (400 si ya está activa), renueva el token en `password_resets` y reenvía el correo de confirmación invocando `EmailController@welcome_email`, retornando la estructura estándar JSON de REDA.

### Vistas
- **packages/Reda/RedaAlojamiento/resources/views/general/modal_verificacion_correo.blade.php**
  Estructura de modales Bootstrap 4.5 e inyección de datos de sesión a JavaScript (`window.RedaVerificacionData` con `rutaActualizarCorreo`, `rutaReenviarCorreo`, `correoNoVerificado` y `csrfToken`). Contiene:
  1. `#reda_modal_confirmar_email_signup`: Muestra el email ingresado en el registro y pregunta "¿Por favor verifique si la dirección de su correo es correcta?", disponiendo de 3 botones interactivos:
     - "Corregir email": despliega el input para editar la dirección antes de enviar.
     - El botón "Re-enviar" se mantiene oculto durante esta etapa, ya que el usuario todavía no ha completado el registro.
     - "Email correcto": procede con el envío regular del formulario de registro.
  2. `#reda_modal_correo_no_verificado_login`: Alerta en login únicamente cuando el usuario intenta acceder con credenciales válidas pero su correo no ha sido verificado, con botón "Re-enviar" directo y botón "Corregir correo" con formulario interactivo y reenvío asíncrono. Al completar cualquiera de esas acciones, el aviso inicial se sustituye por la confirmación de envío; la corrección conserva el mensaje al regresar automáticamente al paso inicial.
  3. `#reda_modal_correo_confirmado_exito`: Mensaje de confirmación exitosa con botón para "Iniciar sesión" tras hacer clic en el enlace del correo.

### JavaScript (Vistas)
- **packages/Reda/RedaAlojamiento/resources/js/vistas/frontend/verificacionCorreo.js**
  Controlador JavaScript del flujo de verificación, reenvío y corrección de correo:
  - Intercepta el formulario `#signup_form` previa validación con jQuery Validate y `ageValidate()`, abre el modal de confirmación antes del envío y permite confirmar o corregir el correo; el botón de reenvío del modal está oculto.
  - Detecta únicamente `correo_no_verificado`, establecido tras un intento de inicio de sesión con credenciales válidas, para desplegar el modal en login y permitir reenvío o corrección.
  - En caso de reenvío exitoso, oculta el texto genérico de correo pendiente y muestra solo la confirmación de reenvío. Al corregir el correo, conserva la confirmación después del cambio temporizado al paso inicial; cancelar también mantiene el estado de éxito y no restaura un aviso contradictorio.
  - Detecta `correo_confirmado_exitoso` para desplegar el modal de bienvenida y enfocar el campo de login.

## Flujo de Pago y Confirmación de Reservas

### JavaScript (Vistas)
- **packages/Reda/RedaAlojamiento/resources/js/vistas/pago/frontend/pagos.js**
  Controlador JavaScript del lado del cliente para el formulario inicial (`#checkout-form`) y el de confirmación (`#payment-form`). Comparte `cargarPlantillas()` para insertar el selector en el campo de mensaje de cada formulario, sin sustituir el texto ya escrito y sin cambiar la validación original del formulario inicial. Implementa validación estricta y reactiva en el cliente cuando aplica la carga de comprobante de pago (`attachment[]`) y nota/mensaje al anfitrión (`note`), como ocurre en pasarelas de Transferencia Bancaria Directa (`DirectBankTransfer`). Utiliza intercepción en fase de captura del DOM (Capture Phase) en el botón de confirmación (`#payment-form-submit`) y en el evento `submit` del formulario para adelantarse a scripts de terceros que deshabilitan el botón de manera prematura. Si falta alguno de los campos obligatorios, cancela la propagación del evento, previene el envío, restaura el estado interactivo del botón y el spinner, y muestra mensajes de error en español estilizados en los contenedores correspondientes (`span.text-danger`), evitando la recarga del navegador y garantizando que el usuario no pierda el archivo del comprobante adjunto. Incluye limpiadores de errores en tiempo real en los eventos `change` e `input`, enfoca y desplaza la vista hacia el primer campo inválido, y activa la animación de espera ("Su reserva está siendo procesada") únicamente cuando el formulario es 100% válido.

## Administración y Menú Lateral (Backend)

### JavaScript (Administración General)
- **packages/Reda/RedaAlojamiento/resources/js/admin/general/menus/menuLateralAdmin.js**
  Orquesta la inyección reactiva y no invasiva de las opciones del plugin REDA en el menú lateral de AdminLTE. Construye "Negocios", "Mediaciones" y "Mensajes y Alertas" con la estructura nativa de navegación (`nav-item`, `nav-link`, `nav-icon` y texto en `p`) para mantener la misma sangría y alineación de las opciones originales. En "Mensajes y Alertas", el enlace de «Alertas» no distribuye los elementos con `justify-content-between`, de modo que el texto permanece junto al icono también cuando la insignia está oculta. La insignia conserva `ms-auto` para situarse a la derecha cuando es visible. El submenú acordeón "Negocios" agrupa "Configurar planes", "Tipos de negocios" y "Atención al comercio", esta última conserva el acceso a `/admin/reda/general/soporte-tecnico`; todos sus enlaces muestran la animación de espera al navegar. También inyecta el submenú "Mediaciones", con opciones desplegables de "Listado" y condicionalmente "Configuración" exclusiva para Rol 1. Para "Mediaciones", si el usuario conectado no posee el elemento `Bookings` en su menú lateral (como ocurre con el Rol 2 "Atención al usuario"), el script busca puntos de anclaje jerárquicos alternativos (`#menu-negocios`, `Properties`, `Customers`, `Dashboard` o el final del contenedor `.sidebar-menu`). Al hacer clic o tocar en "Mediaciones", asegura que en la opción "Listado" también aparezca el contador dinámico de mediaciones activas (`Listado (N)`), sincronizado con el encabezado padre. Mantiene abierto el submenú y resalta la opción activa cuando la ruta coincide con `/admin/reda/disputas` o `/admin/reda/disputas/configuracion`, y actualiza en tiempo real los contadores vía AJAX. En «Pruebas aplicación», al terminar de abrir, desplaza la barra lateral solo lo necesario para mostrar «Reiniciar mediaciones» si se encuentra fuera de su borde inferior; sincroniza el estado accesible y evita acumular animaciones en clics rápidos.
  **Campanita de Alertas en Header y Submenú "Mensajes y Alertas":**
  1. **Campanita en Header:** Inyecta en el navbar superior del panel administrativo (`.navbar-nav.ms-auto`) la campanita `#reda-admin-header-bell` con su badge `#reda-admin-bell-badge`, la cual enlaza a `/admin/reda/alertas` y refleja en tiempo real el número de alertas no leídas.
  2. **Transformación de "Messages":** Reemplaza la opción de enlace simple "Messages" del core por el submenú interactivo "Mensajes y Alertas" (`#menu-mensajes`), que agrupa:
     - "Mensajes": Conduce a la vista original de histórico de mensajes (`/admin/messages`).
     - "Alertas": Conduce a la vista de alertas administrativas (`/admin/reda/alertas`), mostrando la insignia y contador de alertas no leídas (`Alertas (N)`).
     - El submenú está disponible para roles 1 y 2; si el rol 2 no tiene el enlace nativo "Messages" en el DOM, se inserta después de "Mediaciones", "Negocios" o "Properties", en ese orden de preferencia.
  3. **Sincronización Reactiva:** Escucha el evento global `reda:actualizar-contador-alertas` y realiza sondeo periódico cada 60 segundos hacia `/admin/reda/alertas/count-no-leidas`, actualizando dinámicamente tanto la campanita superior como las insignias del menú lateral sin requerir recarga de página.

### Vistas (Administración General)
- **packages/Reda/RedaAlojamiento/resources/views/admin/general/main_footer.blade.php**
  Archivo maestro para la inyección de modales y scripts globales en el panel administrativo. Expone hacia el contexto global de JavaScript el objeto `window.RedaAdminUser` con el ID del administrador, su `roleId`, su nombre de rol, la bandera booleana `tieneAccesoMediaciones` (activa para los roles 1 "Admin" y 2 "Atención al usuario") y la propiedad `esAdminTotal` (true exclusivamente para usuarios con Rol 1 "Admin"), permitiendo que los scripts frontend conozcan el perfil del usuario autenticado sin llamadas adicionales.

### Controladores (Administración)
- **packages/Reda/RedaAlojamiento/src/Http/Controllers/Admin/Disputa/DisputaController.php**
  Controlador para el panel de mediaciones en el backend. Gestiona la visualización, asignación y configuración de mediaciones según el rol del usuario conectado:
  - **Rol 1 (Admin):** Visualiza todas las mediaciones en el panel. Consulta y expone la colección de agentes disponibles (usuarios de la tabla `admin` con roles 1 y 2 activos). Procesa la asignación directa de cualquier agente a una mediación. Accede con exclusividad a los métodos `configuracion()` y `guardarConfiguracion()` para definir los umbrales de mediaciones permitidas.
  - **Rol 2 (Atención al usuario / Agente):** Aplica un filtro estricto en `obtenerDisputasPaginadas`, `obtenerConteoDisputasActivas` y `getDetailModal` para mostrar únicamente las mediaciones que no han sido asignadas o tomadas (`id_usuario_agente_asignado IS NULL` o `0`) y aquellas asignadas a él mismo. Las mediaciones asignadas a otros agentes quedan completamente ocultas y protegidas ante accesos no autorizados. Tiene restringido el acceso a la configuración (403 Forbidden).
  - **Método `asignarAgente`:** Endpoint `POST /admin/reda/disputas/asignar-agente` que guarda en `disputas` el `id_usuario_agente_asignado` y el valor literal `Asignación a agente` en `paso_actual`. Permite a usuarios de Rol 1 asignar o reasignar cualquier agente o a sí mismos, y a usuarios de Rol 2 tomar mediaciones disponibles asignándose a sí mismos. Retorna en la estructura JSON estándar el paso persistido y los datos de avatar y nombre del agente. No modifica mediaciones históricas hasta que se ejecuta una asignación.
  - **Método `ponerEnRevision`:** valida el administrador y el ID, bloquea la fila en una transacción y guarda los valores literales `En revisión` en `estado` y `paso_actual`. El rol 1 puede modificar cualquier mediación; el rol 2 solo las visibles para él (sin asignar o asignadas a él). Devuelve la estructura JSON estándar y registra los errores. No impone restricciones adicionales sobre el estado previo.
  - **Método `obtenerDisputasPaginadas`:** para revisión acepta tanto el estado español persistido como el traducido; con `mostrar_id` localiza la página del caso visible, ordenando por fecha de actualización e ID descendentes, sin modificar los controles normales de paginación.
  - **Métodos de Configuración (`configuracion` y `guardarConfiguracion`):** Endpoints `GET /admin/reda/disputas/configuracion` y `POST /admin/reda/disputas/configuracion/store` protegidos exclusivamente para Rol 1. Gestionan en `settings` las claves históricas `'Cantidad mediaciones permitidas primer aviso'` y `'Cantidad mediaciones segundo aviso y suspensión'`; los mensajes de validación describen el segundo umbral como restricciones, no como inactivación.

### Vistas y Scripts de Administración
- **packages/Reda/RedaAlojamiento/resources/views/admin/disputa/index.blade.php**
  Vista principal del panel de mediaciones para el administrador. Expone las credenciales y perfil del usuario conectado en `window.RedaAdminAccess` (`roleId`, `adminId`, `isFullAdmin`).
- **packages/Reda/RedaAlojamiento/resources/js/admin/vistas/disputa/indexDisputas.js**
  Controlador del dashboard administrativo de mediaciones. Implementa la lógica reactiva de asignación:
  - Para Rol 1: Sustituye el texto del agente no asignado por un control `<select>` con los agentes disponibles y el propio admin. Al seleccionar, ejecuta la asignación vía AJAX con bloqueo de espera y renderiza la foto de perfil y nombre del agente asignado, con soporte para reasignación interactiva.
  - Para Rol 2: Sustituye el texto por un suiche tipo toggle (`form-check form-switch`) con la etiqueta "Tomar mediación". Al activarlo, toma la mediación vía AJAX con animación de espera y actualiza la tarjeta mostrando la foto de perfil y el nombre del agente.
  - `actualizarAsignacionMediacion()` sincroniza el agente y el paso devueltos por el servidor con el selector de la tarjeta, el panel lateral de la mediación seleccionada y el acordeón móvil abierto. Si se selecciona después otra mediación, se utiliza su propio paso actualizado. `generarTimelineHtml()` reconoce el valor persistido en español o su etiqueta traducida.
  - `obtenerPasosMediacion()` suministra los mismos seis pasos a la línea de tiempo y a `renderizarLista()`. `generarOpcionesPasos()` selecciona el valor recibido de `paso_actual` o su etiqueta traducida, incluyendo los dos pasos iniciales deshabilitados; si el valor es nulo o desconocido, muestra «Paso actual no disponible» y emite una advertencia en consola sin escoger otro paso. `ponerMediacionEnRevision()` envía la transición con CSRF; el selector muestra espera, restaura el valor y notifica ante errores, o activa la pestaña de revisión y llama a `cargarMediaciones()` con el ID para ubicar y seleccionar la mediación. Las otras opciones habilitadas aún no ejecutan cambios e informan que no están disponibles. Si el caso ya no figura en la página, se muestra una advertencia. En escritorio «Actualizado» aparece al inicio de la tercera columna; en móvil permanece al final de los datos.
  - `renderizarCabeceraMediacion()` muestra también el estado antes del ID en el lateral de escritorio y el detalle móvil.
- **packages/Reda/RedaAlojamiento/resources/views/admin/disputa/configuracion.blade.php**
  Vista Blade administrativa para la configuración de mediaciones permitidas, reservada para administradores con Rol 1. Incluye los umbrales de primer aviso y de segundo aviso con restricciones de acciones; conserva los identificadores y las claves de almacenamiento existentes. Integra validación y envío asíncrono con animación de espera hacia `route('reda.admin.disputas.configuracion.store')`.
- **packages/Reda/RedaAlojamiento/resources/js/admin/vistas/disputa/configuracionDisputas.js**
  Controlador JavaScript del formulario de configuración de mediaciones permitidas. Añade la clase `reda-admin-configuracion-mediaciones` al `body` cuando existe el formulario para limitar los estilos a esta pantalla. Intercepta el evento submit, valida en el cliente que los valores sean números enteros no negativos y que el segundo aviso no sea menor que el primero, usa terminología de restricciones, activa la animación de espera global (`window.RedaNotificaciones.esperar()`), envía los datos vía AJAX con token CSRF y presenta notificaciones basadas en el formato estándar JSON de REDA.
  `desactivarCargando()` restablece el botón sin cerrar el modal de espera. `mostrarResultado()` transforma ese mismo modal en una notificación de éxito o error para evitar que los temporizadores de `ocultar()` la cierren inmediatamente; si no está disponible `notificar()`, oculta la espera cuando sea posible y muestra una alerta alternativa.

## Sistema de Alertas y Restricciones por Límites de Mediaciones

### Base de Datos y Migraciones
- **packages/Reda/RedaAlojamiento/database/migrations/2026_10_04_000000_crear_tabla_alertas_admin.php**
  Migración que crea la tabla auxiliar `alertas_admin` para almacenar las notificaciones del sistema dirigidas a los administradores:
  - Campos: `id`, `admin_id` (nullable, relación con tabla `admin`), `titulo`, `mensaje`, `tipo` ('primer_aviso', 'suspension', 'general'), `disputa_id` (nullable), `user_id` (nullable, relación con `users`), `leido` (booleano con valor predeterminado 0), `fecha_lectura` (timestamp nullable) y marcas de tiempo (`created_at`, `updated_at`).
  - Cumple estrictamente con las directrices de nomenclatura en español y soporte nullable para todas las columnas excepto la clave primaria.
- **packages/Reda/RedaAlojamiento/database/migrations/2026_10_04_000001_crear_tabla_usuarios_avisos_mediaciones.php**
  Migración que crea la tabla auxiliar `usuarios_avisos_mediaciones` como registro de auditoría y control de umbrales para prevenir envíos duplicados de correos o suspensiones reiteradas:
  - Campos: `id`, `user_id` (relación foránea con `users`), `conteo_mediaciones`, `primer_aviso_enviado` (booleano), `fecha_primer_aviso` (timestamp nullable), `segundo_aviso_enviado` (booleano), `fecha_segundo_aviso` (timestamp nullable), `cuenta_suspendida` (booleano), `fecha_suspension` (timestamp nullable), `motivo` (texto descriptivo) y marcas de tiempo.
- **packages/Reda/RedaAlojamiento/database/migrations/2026_10_18_000002_habilitar_mensajes_para_rol_atencion_usuario.php**
  Migración de datos que asigna el permiso existente `manage_messages` al rol 2 (Atención al usuario), si están registrados tanto el rol como el permiso. Esto habilita las rutas originales `/admin/messages` protegidas por dicho permiso para que el enlace "Mensajes" del submenú funcione realmente; no crea ni altera tablas.

### Modelos Eloquent
- **packages/Reda/RedaAlojamiento/src/Models/Alerta/AlertaAdmin.php**
  Modelo Eloquent para la tabla `alertas_admin`. Define los campos asignables en `$fillable`, casteo booleano para `leido` y timestamp para `fecha_lectura`. Establece las relaciones `admin()` (`App\Models\Admin`), `usuario()` (`App\Models\User`) y `disputa()` (`Reda\RedaAlojamiento\Models\Disputa\Disputa`).
- **packages/Reda/RedaAlojamiento/src/Models/Disputa/UsuarioAvisoMediacion.php**
  Modelo Eloquent para la tabla `usuarios_avisos_mediaciones`. La columna histórica `cuenta_suspendida = 1` identifica restricciones activas, incluso en registros históricos; no implica que deba cambiarse el estado de inicio de sesión. Conserva fechas, motivo y relación `usuario()`.

### Integración y protección de acciones
- **packages/Reda/RedaAlojamiento/resources/lang/es.json**
  Incluye los textos de configuración, bloqueo, primer y segundo aviso sobre restricciones de acciones, sin cambiar las claves históricas de configuración.
- **packages/Reda/RedaAlojamiento/src/RedaAlojamientoServiceProvider.php**
  En `boot()` agrega el middleware de restricciones al grupo `web`, después del inicio de sesión, sin modificar las rutas originales; mantiene las integraciones existentes del plugin.
- **packages/Reda/RedaAlojamiento/src/Http/Middleware/RestringirAccionesPorMediaciones.php**
  `handle()` comprueba el indicador histórico del usuario autenticado antes de permitir crear propiedades y negocios, iniciar mediaciones, comenzar reservas o procesar solicitudes de retiro. Bloquea también las entradas de la pasarela para impedir el acceso directo; devuelve JSON REDA con código 403 a AJAX o redirige con un aviso a los formularios normales. No bloquea el listado de retiros, la edición de elementos existentes, las mediaciones en curso ni los callbacks de pagos.
  Cuando `payments/create_booking` prepara un pago con pasarela mientras el usuario aún no está restringido, `identificarPago()` vincula en sesión el usuario, propiedad, fechas y método. El middleware permite abrir y completar esa pasarela si la restricción aparece después; los callbacks y webhooks siguen disponibles para conciliar pagos ya iniciados. Las sesiones preparadas antes de desplegar esta modificación no tienen esa marca: se deben completar antes del despliegue. Esta medida no altera registros de reservas o pagos existentes.
  Los cuatro registros históricos marcados en el respaldo del 06/11/2026 11:25 quedan sujetos a restricciones si su usuario accede. Dos cuentas no borradas estaban inactivas, una estaba activa y otra borrada lógicamente; no se reactiva ni restaura ninguna automáticamente. Antes de reactivar se debe verificar cada motivo de inactividad en Vesta.

### Servicios y Lógica de Negocio
- **packages/Reda/RedaAlojamiento/src/Services/MediacionAlertaService.php**
  Servicio centralizado que orquesta la verificación automática de umbrales cada vez que se registra una nueva mediación (`DisputaController@store`).
  - **Recuperación de Configuración:** Consulta en la tabla `settings` los parámetros `Cantidad mediaciones permitidas primer aviso` y `Cantidad mediaciones segundo aviso y suspensión`.
  - **Evaluación de Partes Involucradas:** Calcula individualmente el conteo total de mediaciones del turista y del anfitrión, sin filtrar por estado ni resultado y sin depender de quién inició la disputa. El conteo por resultados es un requerimiento independiente pendiente.
  - **Disparo de Primer Aviso:** Si el conteo alcanza o supera el umbral de primer aviso y no ha sido notificado previamente:
    1. Registra la emisión del aviso en `usuarios_avisos_mediaciones` con fecha y hora actual.
    2. Envía correo preventivo al usuario evaluado (`emails.primer_aviso_usuario`).
    3. Envía un mensaje privado al buzón `/inbox` del usuario evaluado usando `receiver_id` con su propio ID y metadato `sender_type = 'admin'` (`MensajeMetadata`).
    4. Envía correo informativo a todos los administradores activos (`emails.primer_aviso_admin`).
    5. Genera un registro en `alertas_admin` para cada administrador activo (`tipo = 'primer_aviso'`).
  - **Segundo aviso y restricciones:** Si el segundo límite es mayor que cero y el conteo lo alcanza o supera, guarda `cuenta_suspendida = 1`, fechas y motivo sin modificar `users.status`. Envía avisos al usuario y administradores y conserva el tipo histórico `suspension` para las alertas. Las restricciones continúan vigentes mientras el indicador permanezca marcado; cambiar el umbral no las levanta automáticamente. Si el segundo límite es cero, no se activa la restricción ni se anuncia un límite de cero en el primer aviso.

### Controladores
- **packages/Reda/RedaAlojamiento/src/Http/Controllers/Admin/Alerta/AlertaController.php**
  Controlador del panel administrativo para la gestión de alertas del sistema.
  - `index()`: Renderiza la vista principal `reda-alojamiento::admin.alerta.index`.
  - `obtenerAlertasPaginadas(Request $request)`: Retorna las alertas en bloques de 10 en 10 (`paginate(10)`) vía AJAX con filtros por estado ('todos', 'no_leidas', 'leidas'), incluyendo el HTML de la barra de paginación renderizado con `admin.general.paginacion` y el conteo de no leídas.
  - `obtenerConteoNoLeidas()`: Retorna el conteo actual de alertas no leídas del administrador conectado para alimentar la campanita del header y la insignia del menú lateral.
  - `marcarLeida($id)`: Marca una alerta individual como leída (`leido = 1`, `fecha_lectura = now()`) y devuelve el conteo actualizado.
  - `marcarTodasLeidas()`: Marca de forma masiva todas las alertas no leídas del administrador actual como leídas y reinicia el contador a 0.

### Estilos (Admin)
- **packages/Reda/RedaAlojamiento/resources/sass/admin/main.scss**
  En la pantalla de configuración de planes administrativos, el selector `#configuracion_planes_container + .content-wrapper` aplica márgenes laterales y padding interno adaptables a encabezados, paneles, pestañas y cajas. El selector `#modal-plan` da al modal de agregar/editar planes un borde ligeramente redondeado, separa encabezado, contenido y pie, y agrega espaciado a las secciones de opciones de pago y beneficios. Para las opciones de tipos de negocios, `#opciones_tipos_de_negocios + .content-wrapper` aplica márgenes, padding y radios suaves a la página, panel, tabla y tarjetas móviles; `#modal-category` estiliza el modal de agregar/editar. Los estilos de ambos módulos reducen sus espacios en pantallas móviles y permanecen aislados del resto del administrador.
  La clase `reda-admin-soporte-tecnico` delimita los márgenes y el padding del listado y detalle de atención al comercio, y los bordes suavemente redondeados de sus paneles, alertas, modal de búsqueda, modal de gestión, confirmaciones y notificaciones. En el detalle, añade 8 px entre la flecha y el texto del botón «Volver al listado». Ajusta también los espacios en móvil, la separación entre filtros y el ajuste de los botones de gestión; los modales compartidos mantienen su estilo original en otras páginas. Los selectores con `!important` contrarrestan exclusivamente utilidades Bootstrap existentes en los modales.
  En `#modal_busqueda_soporte`, las filas de filtros tienen separación horizontal y vertical adaptable, las etiquetas y campos disponen de mayor espacio y los controles presentan bordes discretos. La lupa flotante queda en el pie del modal, que reserva espacio lateral para evitar superponer los filtros y los botones de cancelar o limpiar.
  En configuración de mediaciones, `.reda-admin-configuracion-mediaciones` delimita márgenes del encabezado y contenido, padding de la tarjeta y separación entre etiquetas, campos y textos de ayuda. Tarjeta, campos y botón tienen radios suaves, con espacios reducidos para móvil; los selectores `!important` contrarrestan las utilidades Bootstrap de la tarjeta.
  En el listado de mediaciones, `.reda-select-paso-mediacion` conserva el ancho disponible de su propia línea y usa altura de 28 px y letra de 12 px. Reserva 2,5 rem a la derecha para la flecha y aplica recorte con puntos suspensivos al texto largo, sin alterar los valores ni afectar otros módulos.

### JavaScript (Atención al comercio)
- **packages/Reda/RedaAlojamiento/resources/js/admin/general/soporte_tecnico/indexSoporteTecnico.js**
  El script del listado añade `reda-admin-soporte-tecnico` al `body` cuando existe `#index_soporte_tecnico`. `inicializarSoporteTecnico()` conserva la búsqueda, los filtros, la navegación y las animaciones de espera del listado y de la paginación.
- **packages/Reda/RedaAlojamiento/resources/js/admin/general/soporte_tecnico/showSoporteTecnico.js**
  El script de detalle añade la misma clase cuando existe `#show_soporte_tecnico`, permitiendo aislar también los modales compartidos. `inicializarDetalleSoporte()` conserva la gestión del ticket y las confirmaciones de mantener o eliminar una reseña; las peticiones y sus respuestas no se modificaron.

### Vistas y Plantillas
- **packages/Reda/RedaAlojamiento/resources/views/admin/alerta/index.blade.php**
  Vista administrativa que presenta el panel de Alertas del Sistema. Incorpora botones de filtrado rápido ("Todas", "No leídas" con badge dinámico, "Leídas"), botón de acción masiva "Marcar todas como leídas" con spinner de carga, contenedor asíncrono para las tarjetas de alertas y contenedor inferior para la paginación de 10 en 10.
- **packages/Reda/RedaAlojamiento/resources/views/emails/primer_aviso_usuario.blade.php**
  Plantilla de primer aviso con el límite de restricciones y las cinco acciones afectadas cuando dicho límite está habilitado. Incluye botón al buzón.
- **packages/Reda/RedaAlojamiento/resources/views/emails/primer_aviso_admin.blade.php**
  Plantilla de primer aviso para administradores con el conteo, límite de restricciones y enlace al panel.
- **packages/Reda/RedaAlojamiento/resources/views/emails/suspension_usuario.blade.php**
  Plantilla de segundo aviso: informa las cinco acciones restringidas, que no se modifica el acceso a la cuenta y cómo contactar a soporte. Se conserva el nombre histórico del archivo.
- **packages/Reda/RedaAlojamiento/resources/views/emails/suspension_admin.blade.php**
  Plantilla para administradores que informa las restricciones, los datos de la mediación y que no se modificó el estado de acceso. Se conserva el nombre histórico del archivo.

### JavaScript (Vistas y Clientes)
- **packages/Reda/RedaAlojamiento/resources/js/admin/vistas/alerta/indexAlertas.js**
  Controlador JavaScript del panel de alertas:
  - Carga asíncrona con animación de espera (`window.RedaNotificaciones.esperar()`).
  - Cierra la animación en `finally` con `window.RedaNotificaciones.ocultar()`, la función disponible en el módulo global, tanto al completar como al fallar la petición AJAX de paginación.
  - Renderizado dinámico de tarjetas con código de colores según tipo (advertencia para primer aviso, peligro para suspensión).
  - Paginación interactiva de 10 en 10 sin recargar página.
  - Filtrado en cliente por estado (Todas / No leídas / Leídas).
  - Marcado reactivo de alertas como leídas tanto al pulsar el botón "Marcar como leída", como al hacer clic directamente en cualquier parte de una tarjeta no leída o al pulsar el botón "Ver mediación".
  - Marcado masivo interactivo con spinner mediante `#btn-marcar-todas-leidas`.
  - Disparo del evento global `reda:actualizar-contador-alertas` que sincroniza de inmediato la campanita superior y el submenú lateral.

## Verificación de Identidad (KYC) con Didit — Fase 2: Base de datos, enum y modelos

Estado: en implementación por fases. Esta fase solo crea la base de datos, el enum, la configuración y los modelos; el bloqueo de operaciones, Didit, los controladores y las interfaces llegan en fases posteriores. La tabla `users_verification` (verificación social) no se modifica ni se elimina porque otros controladores dependen de ella; el nuevo KYC es el único mecanismo que autorizará publicaciones, negocios y reservas nuevas.

### Configuración y enums
- **packages/Reda/RedaAlojamiento/config/kyc.php**
  Configuración del KYC cargada con `mergeConfigFrom` como `config('kyc.*')`. Contiene el interruptor de emergencia `bloqueo_habilitado` (`KYC_ENFORCEMENT`), la decisión D1 `bloquear_edicion_publicados`, el país predeterminado `VE`, los parámetros de Didit (tolerancia de 300 s del webhook, confirmación por API antes de aprobar, `vendor_data_por_intento`, intervalo de consulta de respaldo) y la **tabla de equivalencia única** entre estados de Didit (comparación estricta) y estados internos. Define los tipos de documento (cédula de identidad, pasaporte, licencia de conducir, permiso de residencia y documento extranjero) con su código de Didit y si exigen reverso y selfie, los límites de archivos (JPG, JPEG, PNG y PDF, 5 MB, cifrado), los límites diarios de intentos y la **retención** de documentos (90 días tras aprobar, 30 tras rechazo, fallo o expiración, configurable e independiente de la aprobación, sin borrar si hay procesos pendientes). Las credenciales de Didit no se guardan aquí.
- **packages/Reda/RedaAlojamiento/src/Enums/EstadoKyc.php**
  Enum con los estados `not_started`, `pending`, `in_progress`, `manual_review`, `verified`, `rejected`, `failed` y `expired` (valores en inglés, casos en español). Es la única definición de estados y transiciones: `transicionesPermitidas()`, `puedePasarA()`, `esAbierto()`, `autorizaOperaciones()` (solo `verified`) y `permitenNuevoIntento()`. Un fallo automático (`failed`) nunca se confunde con un rechazo manual (`rejected`); desde ambos se puede iniciar una verificación manual o un nuevo intento. Como Didit permite que un revisor cambie una decisión, `failed` puede pasar a `verified` y `verified` puede pasar a `failed`, `in_progress` o `expired` (revocación); estas reglas generales no autorizan acciones administrativas, que KycService restringe por método.
- **packages/Reda/RedaAlojamiento/src/Enums/MetodoKyc.php**
  Enum con los métodos `didit` y `manual`.

### Base de Datos y Migraciones (aditivas; solo se crean, no se ejecutan desde el IDE)
- **packages/Reda/RedaAlojamiento/database/migrations/2026_11_19_100000_crear_tabla_solicitudes_kyc.php**
  Tabla `solicitudes_kyc`: un registro por intento (historial; nunca se sobrescribe). Guarda método, estado, número de intento, datos de Didit (`didit_session_id` único, `didit_estado_original` literal, `didit_resultado` saneado, `didit_ultimo_timestamp`), datos personales (documento, fecha de nacimiento y dirección cifrados), fechas, decisión administrativa y control de retención. `clave_abierta` (UNIQUE) vale `user_id` mientras la solicitud está abierta y `NULL` al cerrarse: impide dos solicitudes abiertas por usuario a nivel de base de datos.
- **packages/Reda/RedaAlojamiento/database/migrations/2026_11_19_100100_crear_tabla_usuarios_kyc.php**
  Tabla `usuarios_kyc`: estado efectivo de autorización de cada usuario (una fila por usuario, `user_id` UNIQUE). Es la única tabla que consultará el bloqueo. Un usuario sin fila equivale a `not_started`. Incluye `solicitud_activa_id`, `verificado_en`, `verificado_por_admin_id`, `expira_en` y `version`.
- **packages/Reda/RedaAlojamiento/database/migrations/2026_11_19_100200_crear_tabla_documentos_kyc.php**
  Tabla `documentos_kyc`: metadatos del archivo (tipo, ruta en el disco privado, MIME detectado, tamaño, `sha256`, cifrado, estado vigente/reemplazado/eliminado). No guarda el archivo.
- **packages/Reda/RedaAlojamiento/database/migrations/2026_11_19_100300_crear_tabla_eventos_kyc.php**
  Tabla `eventos_kyc`: auditoría inmutable. `clave_idempotencia` (UNIQUE) evita reprocesar eventos de Didit.
- **packages/Reda/RedaAlojamiento/database/migrations/2026_11_19_100400_crear_permiso_manage_kyc.php**
  Migración de datos idempotente: crea el permiso `manage_kyc` si no existe y lo asigna solo al rol llamado `admin` que ya posee `manage_admin` (no asume que el id sea 1). Si no encuentra ese rol, registra una advertencia y no asigna nada. No usa `truncate`, no toca `PermissionsTableSeeder` y limpia la caché `permissions`. Todas las claves foráneas hacia `users` usan `restrictOnDelete` para conservar el historial.

### Modelos Eloquent (src/Models/Kyc)
- **SolicitudKyc.php**
  Modelo de `solicitudes_kyc`. Cifra `numero_documento`, `fecha_nacimiento` y `direccion_residencia`; al asignar el número normaliza (mayúsculas, solo letras y números), calcula un hash HMAC-SHA256 con `APP_KEY` para búsquedas exactas (`hashesCandidatosDocumento()` tolera la letra V/E de la cédula) y guarda los últimos 4 caracteres para `numero_documento_enmascarado`. Oculta los campos sensibles en `toArray()` y `toJson()`. Relaciones: `usuario()`, `administrador()`, `documentos()`, `documentosVigentes()`, `eventos()`.
- **UsuarioKyc.php**
  Modelo de `usuarios_kyc`. `esVerificado()` exige estado `verified` y que `expira_en` no haya vencido.
- **DocumentoKyc.php**
  Modelo de `documentos_kyc` con las constantes de tipo (`frente`, `reverso`, `selfie`) y estado.
- **EventoKyc.php**
  Modelo de auditoría: inmutable, `updating` y `deleting` siempre lanzan excepción.
- **ProtegeEscrituraKyc.php**
  Trait que bloquea `creating`, `updating` y `deleting` fuera de la ventana autorizada. Las actualizaciones masivas con `Model::where()->update()` no disparan eventos, por lo que los servicios KYC deben escribir siempre mediante instancias de modelo.
- **packages/Reda/RedaAlojamiento/src/Services/Kyc/GuardiaEscrituraKyc.php**
  `ejecutar()` abre una ventana de escritura (reentrante y siempre cerrada con `finally`); solo KycService y KycDocumentoService la usarán. Garantiza que KycService sea el único responsable de cambiar estados.

### Integración
- **packages/Reda/RedaAlojamiento/src/RedaAlojamientoServiceProvider.php**
  `register()` carga `config/kyc.php` y `config/didit.php` (esta última en `services.didit`) con `mergeConfigFrom` y registra `DiditService` y `KycService` como singletons. `boot()` carga `routes/kyc.php`, registra `KycSincronizarCommand` y lo programa cada 10 minutos sin solaparse.
- **packages/Reda/RedaAlojamiento/resources/lang/es.json**
  Etiquetas de los estados, métodos y tipos de documento del KYC y los mensajes del flujo con Didit.

## Verificación de Identidad (KYC) con Didit — Fase 3: Integración con Didit

Estado: en implementación por fases. Esta fase añade el cliente de Didit, el servicio central, el webhook firmado, los endpoints del usuario para la verificación automática y la consulta de respaldo. Todavía no bloquea ninguna operación (Fase 6) ni tiene pantallas (Fase 7) ni verificación manual (Fase 4).

### Configuración
- **packages/Reda/RedaAlojamiento/config/didit.php**
  Se fusiona en `config('services.didit')` sin editar `config/services.php`. Lee solo de `.env`: `DIDIT_API_URL`, `DIDIT_API_KEY`, `DIDIT_WORKFLOW_ID`, `DIDIT_WEBHOOK_SECRET` y `DIDIT_ENVIRONMENT` (`sandbox` o `production`). Las credenciales nunca van a la base de datos, JavaScript, HTML, respuestas ni logs. Como se fusiona en `register()`, funciona con `config:cache`.

### Servicios (src/Services/Kyc)
- **DiditService.php**
  Cliente de la API oficial: `crearSesion()` (`POST /v3/session/` con `x-api-key`, `workflow_id`, `vendor_data`, `callback`, `callback_method=both`, `language=es` y `metadata`) y `obtenerDecision()` (`GET /v3/session/{id}/decision/`). Valida el UUID antes de armar la URL, exige https, no sigue redirecciones (no reenvía la API key), devuelve solo mensajes seguros en `DiditException` (reintentable ante red, 429 y 5xx). `sanearDecision()` reduce el resultado a estados por característica sin datos personales ni imágenes. `entornoEsperado()` traduce `DIDIT_ENVIRONMENT` a `sandbox`/`live`.
- **DiditException.php**
  Excepción con código HTTP y bandera `reintentable`.
- **FirmaWebhookDidit.php**
  Verificación criptográfica pura del webhook. Acepta `X-Signature-V2` (JSON canónico: claves ordenadas, objetos `{}` conservados, Unicode y barras sin escapar) y `X-Signature` (bytes exactos), también las cabeceras `-Previous` de la rotación de secreto; compara con `hash_equals`, exige `X-Timestamp` dentro de 300 s y fuerza `serialize_precision=-1`. NO acepta `X-Signature-Simple` (obsoleta: solo autentica el sobre). Validada contra la implementación de referencia de Didit en Python.
- **KycService.php**
  ÚNICO responsable de cambiar estados. Lectura: `estaVerificado()` (la consulta que usará el bloqueo, con caché por petición), `estadoDe()`, `solicitudActiva()`, `resumenParaUsuario()`. Escritura: `iniciarDidit()`, `procesarWebhookDidit()` y `sincronizarConDidit()`; todas devuelven la estructura estándar `success/message/mensaje_usuario/respuesta/code`.
  - **Concurrencia:** cada cambio ocurre en una transacción que bloquea (`FOR UPDATE`) la fila del usuario en `usuarios_kyc` (creada antes con `INSERT IGNORE`). Solicitud, estado efectivo y evento de auditoría se escriben juntos. Nunca se llama a Didit dentro de una transacción con bloqueo: `iniciarDidit()` reserva la solicitud, crea la sesión fuera de la transacción y guarda el `session_id`; si Didit falla, la solicitud nueva se cierra como `failed` y el usuario puede reintentar de inmediato.
  - **Webhook:** solo `status.updated` y `data.updated` de sesiones KYC. Comprueba que la sesión exista, que `vendor_data` coincida con el de la solicitud, que el `environment` sea el configurado, mapea el estado con la tabla `kyc.didit.mapa_estados` (comparación estricta) y, antes de aprobar, confirma con la API que la decisión sea `Approved` para ese mismo `vendor_data` (`kyc.didit.confirmar_aprobacion_por_api`). Si la API de Didit no responde devuelve 503 para que Didit reintente.
  - **Idempotencia y orden:** clave `didit:{event_id}` única en `eventos_kyc`, comprobada con el bloqueo tomado. Solo procesa la solicitud activa (`ignorado_sesion_antigua`) y descarta eventos cuyo `created_at` sea anterior al último aplicado (`ignorado_evento_antiguo`; se usa `created_at`, no `timestamp`, porque este se refresca en cada reintento de Didit). Las transiciones inválidas se registran y se ignoran.
  - **Consulta de respaldo:** `sincronizarConDidit()` usa el mismo camino que el webhook, con intervalo mínimo de 30 s por solicitud. No registra evento si no hay cambio.
  - **Avisos:** tras confirmar la transacción emite `EstadoKycCambiado` (punto de enganche de las notificaciones de la Fase 8).
- **GuardiaEscrituraKyc.php**
  Ventana de escritura autorizada (ver Fase 2).

### Eventos
- **packages/Reda/RedaAlojamiento/src/Events/EstadoKycCambiado.php**
  Evento sin datos personales (usuario, solicitud, estados, método, origen) emitido con `DB::afterCommit`.

### Controladores y rutas
- **packages/Reda/RedaAlojamiento/src/Http/Controllers/Kyc/DiditWebhookController.php**
  `recibir()` atiende `POST /webhooks/didit/kyc`: verifica la firma sobre el cuerpo original antes de leer su contenido; 401 si es inválida (solo se registra el motivo y la IP), 413 si supera 2 MB, 503 si falta el secreto (Didit reintenta) y delega en `KycService`.
- **packages/Reda/RedaAlojamiento/src/Http/Controllers/Kyc/KycUsuarioController.php**
  `iniciarDidit()` (`POST kyc/didit/iniciar`: JSON con `respuesta.url` si es AJAX, redirección a Didit si no), `retorno()` (`GET kyc/retorno`: ignora `status` y `verificationSessionId` de la URL, consulta a Didit y muestra el estado real guardado) y `estado()` (`GET kyc/estado`: resumen sin identificadores de Didit, sin caché). El usuario sale siempre de la sesión.
- **packages/Reda/RedaAlojamiento/routes/kyc.php**
  El webhook no usa el grupo `web` (sin sesión ni CSRF) y tiene `throttle:120,1`; las rutas `kyc/*` usan `web`, `locale` y `auth`. La ruta comodín `GET {name}` del núcleo solo captura una parte de la URL: la futura pantalla `/kyc` deberá registrarse antes de ella.

### Comandos
- **packages/Reda/RedaAlojamiento/src/Console/Commands/KycSincronizarCommand.php**
  `reda:kyc-sincronizar [--forzar]` consulta a Didit las verificaciones `in_progress` o `pending` con más de 5 minutos. Se programa cada 10 minutos (requiere `schedule:run` en el cron del servidor).

### Modelos
- **EventoKyc.php**
  Se añadieron las constantes de resultado `ignorado_estado_desconocido`, `ignorado_entorno`, `ignorado_sesion_desconocida`, `ignorado_evento_antiguo`, `rechazado_vendor_data` y `confirmacion_fallida`.

## Verificación de Identidad (KYC) con Didit — Fase 4: Verificación manual y documentos privados

Estado: en implementación por fases. Esta fase añade la verificación manual (datos personales y documentos), el almacenamiento privado cifrado, la descarga protegida, la política de autorización y la retención. Todavía no hay pantallas (Fase 7), panel administrativo (Fase 5), bloqueo de operaciones (Fase 6) ni notificaciones (Fase 8).

### Configuración y soporte
- **packages/Reda/RedaAlojamiento/config/kyc.php**
  Se ampliaron `documentos` (`ruta` desde `KYC_RUTA_PRIVADA`, `tipos_solo_imagen`, `lado_minimo_px`, `lado_maximo_px`, `megapixeles_maximo`, `calidad_jpeg`) y se añadió `manual.edad_minima` (18).
- **packages/Reda/RedaAlojamiento/src/Support/PaisesIso.php**
  Lista ISO 3166-1 alfa-2 usada para validar países (la tabla `country` del proyecto solo contiene Venezuela). Venezuela (`VE`) es el valor predeterminado de los formularios sin impedir otros países.
- **packages/Reda/RedaAlojamiento/src/RedaAlojamientoServiceProvider.php**
  Registra el disco privado `kyc_privado` (driver local, sin URL, permisos 0600/0700; carpeta `storage/app/private/kyc` o `KYC_RUTA_PRIVADA`), los singletons de los nuevos servicios, las políticas (`Gate::policy`) y el comando `reda:kyc-depurar` programado a diario a las 03:30.
  IMPORTANTE: la raíz web de este proyecto es la raíz del código (el `.htaccess` raíz solo bloquea archivos ocultos), por lo que `storage/` es alcanzable por URL. Por eso los documentos se guardan cifrados con nombre UUID y con un `.htaccess` de denegación en su carpeta, y se recomienda definir `KYC_RUTA_PRIVADA` fuera de `public_html`.

### Servicios (src/Services/Kyc)
- **KycDocumentoService.php**
  Valida cada archivo en el servidor: extensión (jpg, jpeg, png, pdf), tamaño (5 MB), tipo MIME REAL con `finfo` que debe coincidir con la extensión (MIME falso), imágenes legibles con límites de dimensiones y memoria, rechazo de código PHP o `<script>` incrustado y recodificación con GD que elimina metadatos, comentarios y datos añadidos (aplica antes la orientación EXIF). Los PDF se inspeccionan fuera de los flujos binarios y dentro de los flujos de objetos comprimidos (`ObjStm`) y se rechazan los que contengan `/JavaScript`, `/JS`, `/Launch`, `/EmbeddedFile`, `/OpenAction`, `/AA`, `/XFA`, `/URI`, `/Encrypt` y similares, incluso ofuscados con `#xx`; la selfie solo admite imágenes. `guardarCifrado()` guarda el archivo cifrado (AES-256 con APP_KEY) con ruta `AAAA/MM/uuid.enc`; `registrarDocumento()` conserva el historial (el vigente pasa a `reemplazado`); `leer()` descifra y comprueba la huella sha256 y que la ruta cumpla el patrón; `registrarAcceso()` audita cada consulta; `eliminarDocumentosDeSolicitud()` borra los archivos conservando las filas y la auditoría. No decide permisos (los decide `KycPolicy`).
- **DocumentoKycInvalidoException.php**
  Excepción con el campo del formulario y un mensaje seguro.
- **ValidadorKycManual.php**
  Normaliza y valida nombres y apellidos (letras, como figuran en el documento), tipo y número de documento, países ISO, fecha de nacimiento (formato `AAAA-MM-DD`, mayoría de edad), ciudad, dirección sin etiquetas, correo (por defecto el del perfil) y la aceptación del tratamiento de datos. Indica qué documentos exige cada tipo (`frente` siempre; `reverso` y `selfie` según `kyc.tipos_documento`).
- **KycService.php** (ampliado)
  `enviarManual()`: valida, guarda los archivos cifrados fuera de la transacción y, con el bloqueo de la fila del usuario, crea la solicitud `manual_review`; impide duplicados (estado abierto o UNIQUE de `clave_abierta`), aplica el límite diario, descarta los documentos que el tipo no exige y borra los archivos escritos si la operación falla. Si había una verificación Didit en proceso la reemplaza (queda `failed` en el historial y no genera un aviso intermedio; un `Approved` tardío de esa sesión se ignora). Marca en la auditoría la coincidencia del número de documento con otro usuario (señal para el revisor, sin bloquear).
  `reenviarCorreccion()`: atiende una corrección pendiente sin cambiar de estado, exige algún cambio, conserva los documentos reemplazados y audita solo los nombres de los campos modificados. `solicitudParaCorreccion()` entrega los datos propios para precargar el formulario. `coincidenciasDocumento()` y `resumenParaUsuario()` (ahora con `puede_solicitar_manual` y los documentos vigentes por id y tipo).
- **RetencionKycService.php**
  Política de retención separada de la aprobación. Calcula la fecha de eliminación = cierre + plazo por estado (`kyc.retencion`, 90 días tras aprobar y 30 tras rechazo, fallo o expiración; `null` = nunca) y elimina solo archivos de solicitudes cerradas. No elimina si el usuario tiene una mediación activa (estado distinto de Cerrado/Cerrada), una cuenta restringida por mediaciones o `retencion_suspendida`. Los plazos se leen de la configuración en cada ejecución. Nunca cambia el estado de verificación.

### Autorización
- **packages/Reda/RedaAlojamiento/src/Policies/KycPolicy.php**
  `verDocumento`, `verSolicitud` y `gestionar`. El usuario solo accede a lo suyo (comparando `user_id` del documento y de la solicitud). El administrador necesita estar activo y tener `manage_kyc` mediante `UserPermission` (un administrador con otros permisos, como el rol Atención a usuario, no puede ver documentos). Un documento eliminado no lo ve nadie.

### Controladores y rutas
- **Http/Controllers/Kyc/KycUsuarioController.php** (ampliado)
  `opcionesManual()` (tipos, países, límites), `enviarManual()` y `reenviarCorreccion()` (multipart; detectan que el cuerpo superó `post_max_size` y responden 413), `solicitudManual()` (datos propios solo si hay corrección pendiente). El usuario sale siempre de la sesión.
- **Http/Controllers/Kyc/KycDocumentoController.php**
  `GET kyc/documentos/{id}`: lee el archivo, lo descifra, verifica su integridad y lo entrega con `nosniff`, sin caché, CSP restrictiva y sin referer; las imágenes en línea y los PDF como adjunto con nombre genérico. Un documento ajeno o inexistente responde 404 (IDOR) y cada consulta queda en la auditoría.
- **routes/kyc.php**
  Nuevas rutas `kyc/manual/opciones`, `kyc/manual/solicitud`, `POST kyc/manual`, `POST kyc/manual/correccion` y `kyc/documentos/{documento}`. Cada límite de tasa lleva su propio prefijo (`kyc_webhook`, `kyc_didit`, `kyc_manual`, `kyc_correccion`, `kyc_documentos`): sin prefijo, `throttle` comparte el contador entre todas las rutas del mismo usuario.

### Comandos
- **Console/Commands/KycDepurarCommand.php**
  `reda:kyc-depurar [--simular]` aplica la retención y muestra el resumen; `--simular` no modifica nada.
- **Console/Commands/KycAuditarRutasCommand.php**
  `reda:kyc-auditar-rutas [--json]` recorre todas las rutas de los controladores vigilados (`kyc.controladores_vigilados`) y verifica que cada una esté clasificada en `operaciones_restringidas` (con middleware `kyc.verificado`) o en `rutas_permitidas` (con justificación). Falla (código 1) si queda alguna ruta sin clasificar o si una restringida no tiene el middleware. Ejecutarlo en Vesta tras cada actualización del núcleo.

### Bloqueo de operaciones (Fase 6)
Un usuario sin KYC verificado no puede publicar ni reservar. El bloqueo se aplica en 4 capas independientes (la interfaz nunca es la barrera): (1) middleware por **acción** de controlador (no por URI), (2) observadores de modelos, (3) Gate `kyc-verificado` y (4) ventana de reserva en sesión. El interruptor `KYC_ENFORCEMENT` apaga las capas 1 y 2 sin tocar código.
- **Exceptions/KycNoVerificadoException.php**
  Excepción de dominio lanzada por las capas de modelo cuando un usuario no verificado intenta una operación restringida.
- **Services/Kyc/BloqueoKyc.php**
  Decide si una operación se bloquea (usuario autenticado del guard `users`, fuera de consola y de `/admin`, respetando `KYC_ENFORCEMENT`) y abre/consulta la ventana de reserva (`session('kyc_reserva_autorizada')`, 45 min, solo abierta por un usuario verificado).
- **Services/Kyc/RespuestaBloqueoKyc.php**
  Construye la respuesta de bloqueo con el texto aprobado: JSON 403 con `respuesta.codigo='kyc_requerido'` y la URL de verificación para AJAX; redirección a `users/edit-verification` con mensaje flash para peticiones normales.
- **Services/Kyc/ClasificadorOperacionKyc.php**
  Resuelve la etiqueta de una ruta (`null`, `reserva_nueva`, `activacion`, `borrador`, `edicion`) a partir de `operaciones_restringidas`. `reserva_nueva` solo se permite si la reserva es propia y está en estado `Processing` (se comprueba en la base).
- **Services/Kyc/AplicadorMiddlewareKyc.php**
  Aplica el manifiesto de `config/kyc.php` a las rutas ya registradas añadiéndoles el middleware `kyc.verificado`. Se ejecuta en un callback `booted` al final de `boot()` para ver también las rutas que el plugin reemplaza (`PaymentController@index`, `gateway/pay/{gateway}/complete` y `/callback`); por eso el manifiesto usa los nombres de acción finales y conserva los originales en `acciones_alternativas`.
- **Services/Kyc/AuditorRutasKyc.php**
  Lógica del comando de auditoría: lista rutas vigiladas y las clasifica (restringida, permitida con justificación, sin clasificar).
- **Http/Middleware/EnsureKycVerified.php**
  Alias `kyc.verificado`. Si la operación es restringida y el usuario no está verificado, responde con `RespuestaBloqueoKyc` (el bloqueo es del servidor, no de la interfaz).
- **Observers/BloqueoKycObserver.php**
  Observador de `Properties`, `Bookings`, `Experiencia` y `ActividadExperiencia`. Bloquea crear/activar publicaciones y crear/confirmar reservas (el chat crea `Bookings` como consulta, con `status='Inquiry'` o vacío en versiones anteriores, y se permite; convertirla en reserva real se bloquea en `updating`).
- **config/kyc.php** (ampliado): `url_seccion`, `reservas`, `controladores_vigilados` (incluye `PasarelaPagoController`, hueco que encontró la auditoría), `operaciones_restringidas`, `acciones_alternativas` y `rutas_permitidas`.

### Panel administrativo KYC (Fase 5)
Se integra en el panel actual (guard `admin`, layout `admin.template`) bajo `admin/reda/kyc`. Exige el permiso `manage_kyc` en 3 capas: middleware de la ruta, `KycAdminController::autorizar()` (Gate `gestionar`, que además exige administrador activo) y `KycService` (lo vuelve a comprobar antes de escribir). Todas las decisiones pasan por `KycService`, único escritor del estado.
- **Services/Kyc/ConsultaKycAdmin.php**
  Consultas de solo lectura: `listar()` (10 por página; grupos pendientes, en proceso, verificados, rechazados, fallidos, expirados; método didit/manual; búsqueda por nombre, correo o número de documento exacto mediante su hash HMAC, con `LIKE ... ESCAPE` para neutralizar comodines), `contadores()` y `detalle()`.
- **Http/Controllers/Admin/Kyc/KycAdminController.php**
  `index`, `show` (cabecera `no-store`; registra la consulta con antirrebote), `aprobar`, `rechazar`, `solicitarCorreccion`, `observacion`, `retencion`, `revelarDocumento` y `documento` (descarga protegida con auditoría del administrador). Respuestas JSON con la estructura estándar.
- **Services/Kyc/KycService.php** (ampliado)
  `aprobarManual()` (exige manual en revisión, sin corrección pendiente, con datos y documentos obligatorios), `rechazarManual()` (motivo obligatorio de 5 a 1000 caracteres; se permite aunque haya una corrección sin atender), `solicitarCorreccion()`, `agregarObservacion()` (historial interno con tope), `suspenderRetencion()`, `revelarNumeroDocumento()` (auditado) y `registrarConsultaAdmin()`. Las decisiones sobre solicitudes Didit se rechazan con 409. Dos administradores simultáneos: la segunda decisión recibe 409 (bloqueo de la fila `usuarios_kyc`).
- **Support/EtiquetasKyc.php**
  Textos y clases visuales traducibles para estados, métodos, orígenes y tipos de evento del historial.
- **Events/CorreccionKycSolicitada.php**
  Evento emitido tras confirmar la transacción de una solicitud de corrección; lo usará la Fase 8 (notificaciones).
- **resources/views/admin/kyc/index.blade.php**
  Listado: tabla en escritorio y tarjetas en móvil, pestañas con contadores, filtros, búsqueda y paginación `admin.general.paginacion`.
- **resources/views/admin/kyc/detalle.blade.php**
  Detalle: datos (documento enmascarado), documentos con miniatura y descarga protegida, resultado de Didit, observaciones, acciones y historial. Todo escapado con `{{ }}`.
- **resources/views/admin/general/main_footer.blade.php** (modificado)
  Añade `tieneAccesoKyc` y `kycPendientes` a `window.RedaAdminUser` para mostrar el menú solo a quien tiene `manage_kyc`.
- **resources/js/admin/vistas/kyc/** (`indexKyc.js`, `detalleKyc.js`, `peticionAdminKyc.js`, `aprobarSolicitudKyc.js`, `rechazarSolicitudKyc.js`, `solicitarCorreccionKyc.js`, `agregarObservacionKyc.js`, `alternarRetencionKyc.js`, `revelarNumeroDocumentoKyc.js`)
  Peticiones AJAX con la estructura del proyecto y animación "Espera"; el modal de rechazo y de corrección exige el texto; el número de documento se revela bajo demanda.
- **resources/js/admin/general/menus/menuKycAdmin.js**
  Inyecta en el menú lateral la entrada "Verificación KYC" (con insignia de pendientes) cuando `tieneAccesoKyc` es verdadero.
- **resources/sass/admin/main.scss** (ampliado): clases `.reda-kyc-*`. **webpack.mix.js** (ampliado): entradas `indexKyc.min.js` y `detalleKyc.min.js`.

### Interfaz del usuario KYC (Fase 7)
Se inyecta con JavaScript en la pantalla existente "Verificaciones" (`users/edit-verification`) sin modificar su vista Blade: la tarjeta "Verificación de identidad" se coloca antes de las verificaciones de correo, Facebook y Google. El script solo se carga en esa pantalla (condición en `views/general/main_footer.blade.php`). El bloqueo de publicar y reservar sigue siendo del servidor; esta interfaz solo guía al usuario. Se compila con `BUILD_ALOJAMIENTO=true` a `public/js/reda/vistas/frontend/kyc/verificacionIdentidad.min.js`.
- **resources/js/vistas/frontend/kyc/verificacionIdentidad.js**
  Punto de entrada. Inyecta el contenedor, carga el estado y maneja los botones (`data-kyc-accion`): `didit` (pide la sesión y navega solo a URL `https://`), `manual` y `corregir` (cargan las opciones y abren el formulario) y `actualizar`. Mientras el estado es `pending` o `in_progress` consulta cada 20 s (solo con la pestaña visible y hasta 45 veces). Cada acción del usuario muestra la animación de espera.
- **resources/js/vistas/frontend/kyc/renderizarTarjetaKyc.js**
  Genera el HTML de la tarjeta según el estado: verificado, solicitud en revisión (con la lista de documentos enviados y su enlace protegido), corrección pendiente (muestra lo pedido), Didit abierto o en revisión, rechazada (con el motivo), fallida, expirada o sin verificar. Todo se escapa; el texto del administrador se muestra con `white-space: pre-wrap`, nunca como HTML.
- **Casilla de aceptación del formulario manual (diseño):** `.reda-kyc-consentimiento` en `resources/sass/main.scss` es una tarjeta flexible con casilla propia (22px, esquinas redondeadas, check SVG con `--primary-color`), enfoque visible y borde rojo si hay error; reemplaza el `.form-check` de Bootstrap, que la montaba sobre el texto.
- **resources/js/vistas/frontend/kyc/formularioManualKyc.js**
  Modal del formulario manual (nuevo o de corrección). Los documentos que pide dependen del tipo elegido (el pasaporte no tiene reverso). Valida en el navegador lo básico (obligatorios, mayoría de edad, formato y tamaño de archivo; la selfie solo admite imágenes), muestra vista previa, y los errores 422 del servidor aparecen junto a cada campo. En corrección precarga los datos, no pide el consentimiento de nuevo y deja los documentos como opcionales.
- **resources/js/vistas/frontend/kyc/peticionUsuarioKyc.js**
  Petición AJAX común (normal y multipart) que siempre devuelve la estructura estándar, con mensajes claros para 401/419 (sesión), 413 (archivos grandes) y 429 (demasiados intentos).
- **consultarEstadoKyc.js**, **iniciarVerificacionDiditKyc.js**, **obtenerOpcionesManualKyc.js**, **obtenerSolicitudCorreccionKyc.js**, **enviarSolicitudManualKyc.js**
  Una función por endpoint (`GET /kyc/estado`, `POST /kyc/didit/iniciar`, `GET /kyc/manual/opciones`, `GET /kyc/manual/solicitud`, `POST /kyc/manual` o `/kyc/manual/correccion`).
- **resources/js/vistas/frontend/kyc/utilidadesKyc.js**
  `t()` (traducción con respaldo), `escapar()`, `mensajeSeguro()` y `formatearTamano()`.
- **resources/sass/main.scss** (ampliado): clases `.reda-kyc-*` del frontend (tarjeta, opciones táctiles, formulario, espacios de archivo); en celular el formulario ocupa toda la pantalla y las opciones se apilan.
- **Http/Controllers/Kyc/KycUsuarioController.php** (modificado): `retorno()` y el fallo de `iniciarDidit()` sin AJAX ahora redirigen a la pantalla de verificaciones (`kyc.url_seccion`) en lugar del dashboard.

### Notificaciones del KYC (Fase 8)
Avisos automáticos cuando cambia una verificación. El usuario recibe un correo; los administradores activos con el permiso `manage_kyc` reciben una alerta en el panel (`alertas_admin`, tipo `kyc`, sin migración porque `tipo` es `varchar`) y un correo. `KycService` solo emite eventos tras confirmar la transacción y no envía nada: `NotificacionesKycService` los escucha (registrados en `RedaAlojamientoServiceProvider`).
- **src/Services/Kyc/NotificacionesKycService.php**
  Escuchas `alCambiarEstado()`, `alSolicitarCorreccion()` y `alAtenderCorreccion()`. `situacionParaUsuario()` y `situacionParaAdministradores()` (públicos y sin efectos) deciden qué avisar: al usuario, `recibida` (solicitud manual nueva), `verificada`, `rechazada`, `correccion`, y, solo si lo decidió Didit (origen `didit_webhook` o `didit_consulta`), `no_completada`, `expirada` y `perdida` (verificación vigente revocada); a los administradores, `nueva_manual`, `correccion_atendida` y `didit_en_revision`. El error técnico al crear la sesión de Didit (origen `sistema`) no se notifica porque el usuario ya lo vio en pantalla. `administradoresDeKyc()` aplica el mismo criterio que `KycPolicy` (administrador `Active` con `manage_kyc`). Las alertas se crean en el momento; los correos se envían tras responder la petición (`app()->terminating()`), para no retrasar al usuario ni al webhook de Didit. Todo va protegido: un error de correo o de alertas se registra (tipo y línea, sin direcciones ni nombres) y nunca interrumpe el KYC. Interruptores en `config/kyc.php` (`notificaciones`: `habilitadas`, `correo_usuario`, `alerta_admin`, `correo_admin`) y `KYC_NOTIFICACIONES=false` en `.env`.
- **src/Events/CorreccionKycAtendida.php**
  Evento nuevo que `KycService::reenviarCorreccion()` emite al confirmarse la transacción cuando el usuario responde una corrección. La solicitud sigue en `manual_review`, por lo que no hay cambio de estado ni `EstadoKycCambiado`; este evento es el que avisa a los administradores.
- **resources/views/emails/kyc_notificacion_usuario.blade.php**
  Plantilla única para los correos al usuario. Recibe título, párrafos, texto del botón y color ya traducidos. No incluye texto libre del administrador (motivo del rechazo o corrección pedida) ni datos del documento: solo avisa y enlaza a `users/edit-verification`, protegida por la sesión.
- **resources/views/emails/kyc_notificacion_admin.blade.php**
  Plantilla para los administradores: título, mensaje, nombre y correo de la cuenta del usuario y botón que abre el panel KYC filtrado por ese correo. Nunca muestra datos del documento.
- **src/Services/Kyc/KycService.php** (modificado): emite `CorreccionKycAtendida`; cabecera y documentación de `reenviarCorreccion()` actualizadas.
- **config/kyc.php** (modificado): bloque `notificaciones`.
- **src/RedaAlojamientoServiceProvider.php** (modificado): singleton de `NotificacionesKycService` y tres `Event::listen`.
- **resources/js/admin/vistas/alerta/indexAlertas.js** (modificado): tipo de alerta `kyc` (ver su entrada más arriba).
- **resources/lang/es.json** (modificado): 42 textos nuevos de los correos y de las alertas.
- **src/Observers/BloqueoKycObserver.php** (ajuste de la integración): ahora considera consulta del chat tanto el estado `Inquiry` (que crea `ChatController` en este repositorio) como el vacío; sin este ajuste un usuario sin KYC no podía iniciar un chat.

### Corrección del perfil de un cliente por el administrador (`/admin/edit-customer/{id}`)
El formulario del administrador solo editaba nombre, apellido, correo, teléfono, contraseña y estado (guarda en `users`). Ahora también permite corregir los datos del perfil que viven en `user_details`: género, dónde vive, fecha de nacimiento, tipo de documento, número de documento y descripción, para atender a un cliente que pide corregirlos. El administrador puede cambiarlos aunque el cliente tenga la identidad verificada (el bloqueo de KYC solo aplica en la cuenta del cliente). Sin modificar la vista ni el controlador originales.
- **src/Services/PerfilClienteAdmin.php**
  `datosParaFormulario()` entrega los valores guardados (la fecha como `AAAA-MM-DD`) y las opciones de los desplegables; `validar()` comprueba y normaliza lo enviado en `perfil_cliente[...]` (género de la lista, residencia hasta 255 caracteres, descripción hasta 5000 sin HTML, fecha real entre 1900 y hoy, par tipo/número con la misma regla del perfil del usuario; ignora claves desconocidas y rechaza valores en arreglo); `guardar()` actualiza `user_details` en una transacción: la fecha se guarda como `año-mes-día` sin ceros (igual que el perfil del usuario) y un valor vacío borra el dato, salvo la fecha, que nunca se borra porque el perfil la exige.
- **src/Http/Middleware/GuardarPerfilClienteAdmin.php** (alias `reda.perfil_cliente_admin`)
  Se aplica solo a `POST admin/edit-customer/{id}` desde el ServiceProvider. Valida antes de ejecutar el controlador (si hay errores vuelve al formulario con el mensaje y no guarda nada) y guarda los datos de perfil solo cuando el controlador original confirmó el guardado (redirección a `admin/customers` con mensaje de éxito), de modo que no quedan cambios a medias si el controlador rechaza el envío (correo repetido, cliente inactivo con reservas, etc.). Registra en `laravel.log` el administrador, el cliente y los campos cambiados, sin valores.
- **resources/js/admin/vistas/cliente/camposPerfilCliente.js**
  Inyecta los seis campos (antes de la contraseña, con las filas `.settings-field-row` del admin) con los valores de `window.RedaPerfilClienteAdmin`, que define `resources/views/admin/general/main_footer.blade.php` solo en `admin/edit-customer/*`. Entrada de compilación agregada en `webpack.mix.js` (`public/js/reda/admin/vistas/cliente/camposPerfilCliente.min.js`).
- Nota: el formulario original, al guardar, pone `profile_image = NULL` (comportamiento preexistente que no se modificó).

### Tipo y número de documento en el perfil (KYC)
`/users/profile` tiene dos campos nuevos: «Tipo de documento» (CI, CE, Rif, Tarjeta de identidad, Pasaporte, Documento Extranjero) y «Número de documento» (letras, números y guiones, p. ej. `E-123456789` o `J-405123456789`; 4 a 20 caracteres sin separadores y máximo 30). Se guardan en `user_details` (sin migración) como `tipo_documento_identidad` (clave: `ci`, `ce`, `rif`, `tarjeta_identidad`, `pasaporte`, `documento_extranjero`) y `numero_documento_identidad` (en mayúsculas), enviados como `details[...]` que el `UserController` original ya persiste. Son opcionales, pero se exigen juntos. Se precargan en la verificación manual y quedan bloqueados con la identidad verificada, igual que nombres y fecha de nacimiento.
- **config/kyc.php** (ampliado): `tipos_documento_perfil` define las opciones y su equivalente en el KYC manual (`tipo_kyc`): CI y Tarjeta de identidad → `cedula_identidad`; CE → `permiso_residencia`; Pasaporte → `pasaporte`; Documento Extranjero → `documento_extranjero`; Rif → ninguno (es un registro fiscal, no un documento con fotografía), por lo que con Rif no se precarga nada.
- **src/Services/Kyc/DatosIdentidadKyc.php** (ampliado): `camposBloqueados()` agrega `documento` si el usuario está verificado y tiene un tipo y número válidos guardados (si no los tiene puede registrarlos una vez, como la fecha de nacimiento). Nuevos: `tiposDocumento()`, `datosParaPerfil()`, `documentoGuardado()`, `errorDocumento()` (única regla de validación), `normalizarNumero()` y `datosParaKycManual()` (tipo KYC y número que se precargan).
- **src/Http/Middleware/ProtegerDatosIdentidadKyc.php** (ampliado): en `POST users/profile`, para cualquier usuario valida el par tipo/número y lo normaliza; si es inválido vuelve al perfil con el mensaje (formato `message`/`alert-class` de la vista original) sin guardar nada del formulario. Con el documento bloqueado restituye los valores guardados (el tipo llega vacío porque el selector va deshabilitado). Los intentos de cambio se registran sin los valores.
- **src/Http/Controllers/Kyc/KycUsuarioController.php** (ampliado): `GET kyc/manual/opciones` incluye `datos_perfil` (`tipo_documento` y `numero_documento` ya traducidos al tipo del KYC; `{}` si no aplica), siempre del usuario autenticado.
- **resources/js/vistas/frontend/kyc/formularioManualKyc.js** (ampliado): en una solicitud nueva usa `datos_perfil` como valor predefinido del tipo y del número (siguen editables); en una corrección mandan los datos de la solicitud.
- **resources/js/vistas/dashboard/perfilUsuario.js** (ampliado): `agregarCamposDocumento()` inserta los dos campos tras «Dónde vives», con validación del navegador mediante el validador del formulario original; `bloquearDatosIdentidad()` bloquea el tipo (deshabilitado) y el número (solo lectura). **resources/views/general/main_footer.blade.php** (ampliado): define `window.RedaPerfilDocumento`. **resources/lang/es.json**: 11 textos nuevos y el aviso actualizado.

### Datos de identidad bloqueados en el perfil (KYC)
Cuando la identidad del usuario está verificada (`usuarios_kyc.estado = verified` y vigente, por la vía manual o por Didit), en `/users/profile` el usuario ya no puede cambiar su nombre, apellido ni fecha de nacimiento. El administrador sí puede, desde el panel (`admin/customers/...`), que no pasa por esta protección. El bloqueo se hace cumplir en el servidor; la interfaz solo evita que el usuario lo intente. Se desactiva con `KYC_BLOQUEAR_DATOS_IDENTIDAD=false` (`config/kyc.php`, `bloquear_datos_identidad`).
- **src/Services/Kyc/DatosIdentidadKyc.php**
  Única fuente de la regla. `camposBloqueados($usuarioId)` devuelve `['nombres', 'fecha_nacimiento']` si el usuario está verificado (consulta `KycService::estaVerificado()`), `[]` en cualquier otro estado, si la verificación venció o si la protección está apagada. La fecha solo se bloquea si ya hay una fecha de nacimiento válida guardada en `user_details.date_of_birth` (`año-mes-día` sin ceros); si un usuario verificado no tiene ninguna, puede registrarla una vez, porque el perfil la exige y de lo contrario no podría guardar. `fechaNacimientoGuardada()` devuelve `[año, mes, día]` o `null`.
- **src/Http/Middleware/ProtegerDatosIdentidadKyc.php** (alias `kyc.datos_identidad`)
  Se aplica solo a `POST users/profile` (lo añade el ServiceProvider en el callback `booted`, junto al aplicador de KYC). Si el usuario autenticado tiene campos bloqueados, sustituye en la petición `first_name`, `last_name` y `birthday_year/month/day` por los valores guardados, de modo que `UserController@profile` (sin modificar) siempre recibe los datos reales aunque el navegador envíe otros, no envíe los selectores deshabilitados o se manipule la petición. Valores enviados como arreglo se tratan como intento de cambio. No interviene en GET, sin sesión, en `/admin` ni con la protección apagada. Cada intento de cambio se registra en `laravel.log` solo con el id del usuario y el nombre de los campos (nunca los valores).
- **resources/views/general/main_footer.blade.php** (ampliado)
  En `/users/profile` define `window.RedaDatosIdentidadBloqueados` (los campos bloqueados) antes de cargar `perfilUsuario.js`.
- **resources/js/vistas/dashboard/perfilUsuario.js** (ampliado)
  `bloquearDatosIdentidad()`: nombre y apellido quedan de solo lectura (se siguen enviando), los tres selectores de fecha se deshabilitan (el servidor restituye su valor), las etiquetas muestran un candado y se agrega un aviso bajo el título de la tarjeta «Información personal» explicando el motivo y que se contacte a soporte. Los demás campos (correo, teléfono, género, residencia, descripción) siguen editables.
- **resources/sass/main.scss** (ampliado): `.reda-campo-bloqueado`, `.reda-campo-bloqueado__icono` y `.reda-perfil-usuario__aviso-identidad`. **resources/lang/es.json** (ampliado): el texto del aviso. **config/kyc.php** (ampliado): `bloquear_datos_identidad`.

### Eliminar la verificación de un usuario (KYC)
Acción del panel administrativo para borrar por completo la verificación de un usuario y dejarlo en `not_started`, de modo que pueda volver a verificarse (por ejemplo, si se aprobó por error). Requiere `manage_kyc` (ruta, controlador y servicio), motivo obligatorio de 5 a 500 caracteres y una casilla de confirmación. Pestaña "Eliminadas" para consultar quién, cuándo, por qué y qué se eliminó.
- **src/Services/Kyc/KycService.php** (ampliado): `eliminarVerificacion($adminId, $solicitudId, $motivo, $ip)`. En una transacción con la fila de `usuarios_kyc` bloqueada: borra `documentos_kyc` y `solicitudes_kyc` del usuario (en ese orden por las claves foráneas `RESTRICT`), reinicia `usuarios_kyc` (estado `not_started`, sin solicitud activa, sin verificación vigente, versión +1) y registra el evento `kyc_eliminado` (administrador, IP, estado anterior, motivo, método y cantidades). Los eventos anteriores se conservan: no contienen datos personales y pierden el vínculo con la solicitud (`ON DELETE SET NULL`). Los archivos físicos se borran después de confirmar la transacción; si alguno no se puede borrar queda huérfano, cifrado y sin vínculos, y la respuesta lo informa (`archivos_pendientes`). Una verificación de Didit abierta no se cancela en Didit: sus webhooks posteriores se ignoran (sesión desconocida). Responde 403 sin permiso, 422 sin motivo válido y 404 si ya no existe (otro administrador la eliminó). Emite `VerificacionKycEliminada` al confirmarse.
- **src/Services/Kyc/KycDocumentoService.php** (ampliado): `eliminarArchivosFisicos(array $rutas)` borra los archivos de las rutas (solo con el formato `AAAA/MM/uuid.enc`) y devuelve cuántos no se pudieron borrar.
- **src/Events/VerificacionKycEliminada.php**
  Evento con `usuarioId` y `adminId`. No transporta el motivo para que no llegue al correo del usuario.
- **src/Services/Kyc/NotificacionesKycService.php** (ampliado): `alEliminarVerificacion()` envía al usuario el correo "Tu verificación de identidad fue eliminada" (sin el motivo, con enlace a la pantalla de verificaciones). Respeta `KYC_NOTIFICACIONES` y los interruptores de `config/kyc.php`.
- **src/Services/Kyc/ConsultaKycAdmin.php** (ampliado): `contadores()` incluye `eliminadas`; `listarEliminaciones()` (10 por página, de la más reciente a la más antigua) e `historialUsuario()` (datos de la cuenta y eventos de auditoría, 10 por página).
- **src/Http/Controllers/Admin/Kyc/KycAdminController.php** (ampliado): `eliminar()` (POST), `eliminadas()` y `historial()` (GET, con `Cache-Control: no-store`).
- **routes/kyc.php** (ampliado): `POST admin/reda/kyc/{id}/eliminar`, `GET admin/reda/kyc/eliminadas` y `GET admin/reda/kyc/historial/{usuario}`, con el mismo grupo y permiso `manage_kyc`.
- **src/Support/EtiquetasKyc.php** (ampliado): etiqueta del evento `kyc_eliminado`.
- **resources/views/admin/kyc/partials/pestanas.blade.php**
  Pestañas del panel, compartidas por el listado, "Eliminadas" y el historial; agrega la pestaña "Eliminadas" con su contador.
- **resources/views/admin/kyc/eliminadas.blade.php**
  Lista de eliminaciones: tabla en escritorio y tarjetas en móvil, con usuario, administrador, estado que tenía, cantidades, motivo (conserva saltos de línea con CSS, nunca como HTML) y enlace al historial; paginación de 10 en 10.
- **resources/views/admin/kyc/historial.blade.php**
  Historial de auditoría de un usuario con los eventos que se conservan; muestra el motivo de cada eliminación.
- **resources/views/admin/kyc/detalle.blade.php** y **index.blade.php** (modificados): el detalle agrega la tarjeta "Eliminar verificación" y su modal (motivo y confirmación); el listado usa el parcial de pestañas.
- **resources/js/admin/vistas/kyc/eliminarVerificacionKyc.js**
  Función AJAX con la estructura estándar (`peticionAdminKyc`). `detalleKyc.js` (modificado) valida el motivo y la casilla, muestra la animación de espera y, al terminar, lleva a "Eliminadas" porque la solicitud ya no existe.
- **resources/sass/admin/main.scss** (ampliado): `.reda-kyc-motivo`. **resources/lang/es.json** (ampliado): 33 textos.

## Sistema de Puntos de Control y Memoria Operativa

### Archivos de Control en Tiempo Real
- **previo_cambios_realizados.md**
  Archivo ubicado en la raíz del proyecto que actúa como punto de control en tiempo real durante procesos de desarrollo en curso. Su propósito es prevenir la pérdida de contexto o avances inacabados ante eventualidades como cortes de suministro eléctrico o pérdidas de conectividad a Internet.
  - **Protocolo de Lectura:** Al inicio de cada sesión o antes de iniciar modificaciones, la IA lo lee obligatoriamente para verificar si existió una interrupción previa y en qué punto exacto quedaron los cambios.
  - **Reinicio Limpio:** Tras refrescar la memoria, se limpia e inicializa con la nueva tarea activa para evitar basura acumulada de sesiones anteriores.
  - **Registro Progresivo:** Durante tareas extensas o con múltiples archivos, la IA registra progresivamente cada archivo modificado o creado a medida que avanza, salvaguardando el progreso antes de continuar al siguiente paso.

### Modalidad de Trabajo Autónomo y Reporte Final
- **Directrices en GEMINI.md y REDA_PAUTAS_DESARROLLO.md:**
  Define el modelo operativo de trabajo autónomo de la IA ante solicitudes de desarrollo y mantenimiento en el proyecto:
  - **Ejecución Directa y Continua:** La IA aplica todas las modificaciones y creaciones de código fuente de forma directa y autónoma, sin realizar pausas intermedias ni requerir aceptación/rechazo manual paso a paso por parte del usuario.
  - **Salvaguarda Progresiva:** Mantiene actualizado en tiempo real el archivo `previo_cambios_realizados.md` durante el proceso de desarrollo.
  - **Documentación Completa y Reporte Exhaustivo:** Al culminar todas las modificaciones, la IA actualiza obligatoriamente `LOG_DESARROLLO_REDA.md`, este manual técnico y las cabeceras correspondientes, entregando al usuario un informe final claro, pedagógico y detallado con los archivos intervenidos, las soluciones implementadas y las instrucciones pertinentes para el servidor Vesta de desarrollo.
