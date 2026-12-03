# Información para el desarrollo del plugin packages/Reda/RedaAlojamiento en este proyecto de alojamientos (hospedajes) "Torbian" desarrollado en Laravel

## Plugin packages/Reda/Alojamiento
Este no es un proyecto propio, es de otro "autor" y es parecido a la famosa aplicación Airbnb para ofrecer hospedaje de apartamentos, casas, habitaciones, etc para hospedaje de temporada.
El usuario solicitó crear un módulo de "Experiencias" para ofrecer a los huéspedes, pero luego cambió de opinión y pidió que en lugar de "Experiencias" fuese algo más amplio como "Negocios". Cualquier negocio que ofrezca productos y/o servicios para los huéspedes. Así que de ahora en adelante las "experiencias" se refieren a "negocios" y las actividades de las experiencias ahora son los productos y servicios.

## Directrices del proyecto
Evitar en lo posible modificar los archivos originales del proyecto. Si es muy necesario agregar dos o tres líneas en un archivo original para agregar algún gancho o filtro parecidos a los usados en Wordpress para adicionar código personalizado
Evitar modificar las vistas .blade y más bien inyectar código html mediante javascript
Antes de alterar por JavaScript el HTML de una vista original, buscar primero en `packages/Reda/RedaAlojamiento` un archivo JavaScript existente cuya responsabilidad esté relacionada con esa vista o requerimiento y reutilizarlo. No agregar lógica en archivos de otro propósito (por ejemplo, código de chat para cambiar una tarjeta de propiedad). Si no existe un script específico adecuado, revisar si hay un JavaScript general del plugin que corresponda al alcance; si tampoco existe, crear un archivo JavaScript nuevo con responsabilidad y ubicación acordes a la vista o funcionalidad, e integrarlo con el proceso de carga y compilación del plugin.
Cambiar el comportamiento del proyecto usando Javascript. En caso que se modifique mucho una vista, entonces crear una vista en el plugin con el mismo nombre, para que la aplicación cargue la nueva vista en lugar de la vista original, así como se hace cuando se modifica un tema en Wordpress.
Evitar modificar las tablas originales de la base de datos, en su lugar crear tablas auxiliares que se vinculen a las tablas originales
La creación o modificación de nuevas tablas, hacerlas con archivos de migraciones
Considerar siempre hacer una buena vista para escritorio y para dispositivos móviles
El idioma del plugin es español: Los nombres de los archivos de modelos, vistas, controladores y otros deben estar en español.
Los nombres de tablas y columnas deben estar en español.
Los nombres de variables deben estar en español.

## Memoria de Sesiones (Gemini CLI y Gemini Code Assist)
- **Documentos de actualización exclusiva del usuario:** Nunca modificar `documentacion-torbian-2/requerimientos.md`, `documentacion-torbian-2/historia_del_sistema.txt` ni `documentacion-torbian-2/documentacion_tecnica.txt`; el usuario los mantiene manualmente.
- **Log de Progreso:** Cada vez que inicies una nueva sesión, debes leer obligatoriamente el archivo `LOG_DESARROLLO_REDA.md`. Esto te permitirá recordar automáticamente todos los trabajos realizados anteriormente sin que el usuario tenga que repetirlos.
- **Pautas Técnicas:** Antes de realizar cualquier cambio técnico, estructural o de lógica en cualquier proceso de la aplicación, es OBLIGATORIO leer el archivo `REDA_PAUTAS_DESARROLLO.md`. Este archivo contiene las "Reglas de Oro" y directrices críticas que garantizan la estabilidad, consistencia e integridad de todo el sistema, y su cumplimiento es mandatorio para evitar regresiones o fallos en los flujos de negocio.
- **Punto de Control en Procesos Extensos (`previo_cambios_realizados.md`):** Al iniciar cualquier tarea o sesión de modificaciones, la IA debe leer obligatoriamente el archivo `previo_cambios_realizados.md` en la raíz del proyecto para refrescar la memoria sobre el punto exacto donde quedaron los cambios si ocurrió una caída de conexión a Internet o corte de electricidad. Inmediatamente después de leerlo para refrescar el contexto, debe vaciar/reinicializar el archivo con la nueva tarea en curso para evitar acumular basura de sesiones anteriores. Durante el desarrollo de tareas extensas o cambios que involucren múltiples archivos, la IA debe ir registrando progresivamente en `previo_cambios_realizados.md` cada archivo modificado o creado y el avance previo a medida que lo va realizando, sirviendo como salvaguarda en tiempo real. Al culminar la tarea completa, se traslada el informe final definitivo a `LOG_DESARROLLO_REDA.md` y `manual_tecnico_plugin_reda_alojamiento.md`.
- **Registro de Avances:** Al finalizar "CADA PETICIÓN" que haga el usuario en la línea de comandos de Gemini CLI o e en el prompt de Gemini Code Assist se debe actualizar el archivo "LOG_DESARROLLO_REDA.md": Mencionar cada una de las rutas de los achivos que se modificaron o crearon y hacer un resumen técnico de los cambios que se realizaron en los archivos existentes o del código de los nuevos archivos creados. Así se podrá llevar un hilo de todas las modificacione que has realizado en la aplicación. Esta actividad debe ser ejecutada tanto si se está usando Gemini CLI como si se usa Gemini Code Assist que viene integrado con el IDE Cloud Editor.
- **Exportación de Conversaciones:** Para guardar el diálogo literal, utiliza el comando `/chat share last_chat_export.md` y luego ejecuta el script `./registrar_sesion.sh`.

## Archivos de migraciones
- Solo crear los archivos de migraciones, no ejecutarlos.
- Los nombres de tablas y columnas deben estar en español
- Solicitar a Gemini que cree los archivos de migraciones en la carpeta: packages/Reda/RedaAlojamiento/database/migrations en mi IDE Cloud Shell Editor.
- Subir el archivo de migraciones al servidor Vesta de Desarollo
- Ejecutar la migración en el servidor Vesta de Desarollo:
    sudo -u appvac php8.2 artisan migrate
- Los nombres de los archivos de migración deben ser en español
- Cuando se haga una migración todas las columnas nuevas de cualquier tabla, deben aceptar valores nulos, excepto el ID de la tabla.
- Recordad cuando se haga una migración crear o modificar el archivo modelo correspondiente en el directorio: 
    packages/Reda/RedaAlojamiento/app/Models

## Revisión obligatoria de datos antes de cambios de aplicación
- Cuando una solicitud implique que la aplicación consulte, inserte, actualice o elimine datos de la base de datos, antes de modificar el código revisar el respaldo más reciente disponible en `documentacion-torbian-2/BD` que siga este patrón: `appvac_torbDev2-AAAAMMDD-HHMM.sql` (`AAAAMMDD` es la fecha y `HHMM` la hora de generación).
- **Validación obligatoria de vigencia antes de iniciar:** comparar la fecha actual del día con la fecha `AAAAMMDD` del nombre del respaldo más reciente. Si la fecha del respaldo es anterior a la fecha actual, detener el trabajo solicitado y pedir al usuario que genere y proporcione un respaldo actualizado; no realizar consultas a la base de datos ni cambios de código o datos mientras tanto. No continuar hasta confirmar que el respaldo ya no es anterior a la fecha actual.
- Confirmar la fecha/hora del respaldo y usar el archivo más reciente, no asumir que un respaldo anterior representa el estado actual. Si no existe un respaldo adecuado, es demasiado antiguo o no incluye las tablas necesarias, solicitar al usuario uno actualizado o los datos faltantes antes de implementar una solución dependiente de esos datos.
- Identificar las tablas, columnas, claves y relaciones implicadas; inspeccionar tanto su estructura como sus registros relevantes. Proyectar cómo se comportará el cambio con los datos existentes y verificar los casos importantes, incluidos estados, fechas, registros eliminados lógicamente y datos relacionados, cuando correspondan.
- Revisar incongruencias relevantes para la solicitud, por ejemplo referencias huérfanas, duplicados, rangos de fechas inconsistentes, reservas activas sin bloqueos o bloqueos sin reservas activas. No considerar automáticamente todo bloqueo sin reserva como error: puede ser manual. Determinarlo con evidencia y conservar datos históricos o bloqueos deliberados.
- Si se identifica una corrección de datos necesaria, explicar la evidencia y el impacto, y proponer SQL específico, limitado y verificable (consulta previa, condición precisa, resultado esperado y consulta posterior). Para cambios que puedan afectar datos, recomendar respaldo previo y una transacción cuando la interfaz de la base permita mantenerla abierta. No ejecutar SQL ni comandos de base de datos desde este entorno; el usuario los ejecuta en Vesta/phpMyAdmin y confirma el resultado.
- No modificar ni reescribir los archivos de respaldo `.sql`; son evidencia de datos y se mantienen como insumos de solo lectura.

## Estilo de Código General
- Los comentarios deben estar en español.
- Usar nombres de variables descriptivos en español.

## Estilos CSS
- En este proyecto se usan las siguientes versiones de Bootstrap:
    - En el Frontend se utiliza Bootstrap 4.5
    - En el Backend se utiliza Bootstrap 5.2.3
- El plugin Reda/Alojamiento tiene sus propios estilos:
Los estilos del frontend deben estar inspirados en los estilos de la popular aplicación Airbnb. Creo que son estilos con directrices de Material Design de Google aunque no estoy seguro.
Para el admin: packages/Reda/RedaAlojamiento/resources/sass/admin/main.scss (por favor codificar los estilos del admin en este archivo)
Para el frontend: packages/Reda/RedaAlojamiento/resources/sass/frontend/main.scss (por favor codificar los estilos del frontend en este archivo)
Esos estilos se agregan al proyecto principal en los archivos:
"packages/Reda/RedaAlojamiento/resources/views/admin/general/main_head.blade.php"
"packages/Reda/RedaAlojamiento/resources/views/general/main_head.blade.php"
Los índices o listas para las vistas de escritorio pueden hacerse con "table" pero para las vistas de celular deben ser más modernos tipo tarjetas bien ordenadas y con una buena interfaz agradable para manipular en el celular.

## JavaScript Específico (Backend y Frontend)
- Utiliza la sintaxis moderna de ES6+ (`const`, `let`, funciones flecha).
- Se usará javascript puro con jquery. Aprovechando al máximo jquery y cualquier otra librería de javascript que permita simplificar el código y economizar tiempo de desarrollo.
- El código Javascript del plugin se encuentra en: 
Para el admin: packages/Reda/RedaAlojamiento/resources/js/admin/
    Y se divide en dos carpetas: 
        general (javascript para uso general en el proyecto)
        vistas (javascript para nuevos módulos del plugin)
Para el frontend: packages/Reda/RedaAlojamiento/resources/js
    Igualmente se divide en dos carpetas:
        general (javascript para uso general en el proyecto)
        vistas (javascript para nuevos módulos del plugin)
Para archivos que cambian el comportamiento de las vistas del dashboard del usuario:
packages/Reda/RedaAlojamiento/resourses/js/vistas/dashboard/
Para archivos que cambian el comportamiento de las vistas del frontend:
packages/Reda/RedaAlojamiento/resourses/js/vistas/frontend/
Para archivos javascript de uso general en el dashboard del usuario y el frontend de la aplicación:
packages/Reda/RedaAlojamiento/resourses/js/general/
Para archivos de nuevos módulos del plugin
packages/Reda/RedaAlojamiento/resourses/js/vistas
Para archivos del admin (backend)
packages/Reda/RedaAlojamiento/resourses/admin/
Para que se carguen los archivos javascript se deben agregar a alguno de estos archivos según corresponda:
packages/Reda/RedaAlojamiento/resources/views/admin/general/main_footer.blade.php
packages/Reda/RedaAlojamiento/resources/views/general/main_footer.blade.php
packages/Reda/RedaAlojamiento/resources/js/general/main.js

Las peticiones ajax tendrán esta estructura:
    Función llamadora:
        import { eliminarExperiencia } from './eliminarExperiencia.js';

        (function( $ ) {
        "use strict";
        const containerId = '#index_experiencias';
        if ($(containerId).length) {
            $(function() {
                $(document).on('click', '.btn-eliminar-experiencia', async function(e) {
                    e.preventDefault();
                    const respuestaEliminarExperiencia = await eliminarExperiencia(id);
                    if (respuestaEliminarExperiencia.success) {
                        //
                    } else {
                        //
                    }
                });
            });
        }
        })(jQuery);

    Función llamada:
        // import ...

        export const eliminarExperiencia = (idExperiencia) => {
            return new Promise((resolve) => {
                (function( $ ) {
                    $.ajax({
                        url: APP_URL + '/reda/experiencias/eliminar-experiencia/' + idExperiencia, // Ajusta la ruta según tu web.php
                        type: 'DELETE',
                        data: {
                            "_token": $('meta[name="csrf-token"]').attr('content'),
                        },
                        success: function(data) {
                            resolve(data);
                        },
                        error: function (x, xs, xt) {
                            // 1. Intentamos obtener el JSON que el servidor envió junto con el error 400
                            let respuestaServidor = {};
                            try {
                                // x.responseText contiene el cuerpo del JSON enviado por Laravel
                                respuestaServidor = JSON.parse(x.responseText);;
                            } catch (e) {
                                respuestaServidor = {};
                            }
                            console.log('respuestaServidor', respuestaServidor);

                            const mensajeErrorBase = window.RedaAlojamientoJson["Error en el servidor de Torbian"] || 'Error en el servidor de Torbian';
                            const detalleError = respuestaServidor.message ? `<br />${respuestaServidor.message}` : '';

                            // 2. Construimos la respuesta usando los datos reales del servidor si existen

                            let respuesta = {
                                'success': false,
                                'message' : window.RedaAlojamientoJson["Error eliminando experiencia"] || 'Error eliminando experiencia',
                                'mensaje_usuario': respuestaServidor.mensaje_usuario ?? `${mensajeErrorBase}.${detalleError}`,
                                'respuesta': respuestaServidor.respuesta || '',
                                'code': x.status !== 0 ? x.status : 504,
                            };
                            resolve(respuesta);
                        }
                    })
                })(jQuery);
            });
        }
Siempre que se haga una petición ajax se debe mostrar una animación "Espera" hasta que responda el servidor
Esas reglas de las peticiones ajax son solo para los archivos nuevos que se creen en el plugin packages/Reda/RedaAlojamiento. Si los archivos originales del proyecto no cumplen con esas reglas se dejan como están ya que ellos fueron creados de acuerdo a las directrices del autor del proyecto original

## Herramienta de desarrollo
- webpack.mix.js (La configuración de Laravel Mix y los scripts se definen aquí, pero se compilan EXCLUSIVAMENTE en el servidor Vesta de desarrollo mediante `./compilar.sh`. NUNCA compilar en el entorno local de Cloud Shell Editor).

## PHP 
- Para la conexión a base de datos, usa la librería `PDO`. Nunca uses funciones antiguas como `mysql_*`.
- Este proyecto está desarrollado en Laravel versión 11.

Las respuestas del servidor para funciones internas y peticiones ajax tendrán esta estructura:
    $respuesta = [
        'success' => true,
        'message' => __('Experiencia eliminada'), // Un mensaje corto para uso del desarrollador o soporte técnico
        'mensaje_usuario' => __(Experiencia eliminada con exito'), // Un mensaje explicativo y traducido para el usuario
        'respuesta' => '', // La respuesta esperada por la función llamadora, puede ser '', un string, vector u objeto
        'code' => 200
    ];
    return response()->json($respuesta, $respuesta['code']);
Esa estructura de respuesta debe aplicarse para cualquier tipo de función en el servidor, en los controladores y otros archivos que ejecute funciones globales, ya que si por ejemplo se accede a la base de datos o tal vez una respuesta negativa de una API externa, puede ocurrir un error y el detalle de ese error debe ir en el atributo "respuesta" y cuando todo es positivo y la función llamadora necesita una respuesta, tal vez un string, un valor numérico, un vector u objeto eso debe ir en el atributo "respuesta" y la función llamadora accedería a ese atributo para obtener la respuesta requerida y ejecutar algún otro proceso dependiendo de la respuesta o tal vez mostrarla al usuario.
Si por ejemplo en alguna respuesta de una función el atributo "respuesta" del json no aplica o no hace falta se debe enviar entonces un cadena vacía, pero siempre deben estar todos los atributos de la estructura de la respuesta, por ejemplo: 

    $respuesta = [
        'success' => true,
        'message' => __('Experiencia eliminada'), 
        'mensaje_usuario' => __(Experiencia eliminada con exito'), 
        'respuesta' => '', // Si no hay nada que enviar se asigna un cadena vacía, pero siempre deben estar presentes todos los atributos de la estructura de la respuesta
        'code' => 200
    ];


## Traducciones
En este plugin se usan dos tipos de traducciones: 
    Archivo php: packages/Reda/RedaAlojamiento/resources/lang/es/messages.php
    Archivo .json: packages/Reda/RedaAlojamiento/resources/lang/es.json
Inicialmente se comenzó a usar la traducción con archivo php, pero resulta muy incómoda así que se decidió agregar la traducción con archivo .json que es más sencilla. Los textos que usan el archivo php se mantendran y cualquier nueva traducción se hará con el archivo .json.
Las traducciones con .json se harán así:
    En los controladores:
        $respuesta = [
            'mensaje_respuesta' => __('Verificación exitosa'), ....
    En las vistas blade se accede a las traducciones:
        <p>{{ __('Prueba de integración con Mercado Libre para importar productos') }}</p>
    En los archivos Javascript se accede a las traducciones de esta manera:
        En las validaciones:
            messages: {
                titulo: {
                    // Si no encuentra la traducción, muestra el texto que tú escribas a la derecha
                    required: window.RedaAlojamientoJson["Nombre del negocio"] || "Nombre del negocio",
                    minlength: window.RedaAlojamientoJson["Mínimo 5 caracteres"] || "Mínimo 5 caracteres"
                }
            }
        En los contenidos dinámicos cargados con Javascript:
            // HTML del Modal
            const modalHtml = `
                <div class="modal fade" id="${modalId}" tabindex="-1" role="dialog" aria-labelledby="modalLabel" aria-hidden="true">
                    <div class="modal-dialog" role="document">
                        <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title" id="modalLabel">${window.RedaAlojamientoJson["Listado del Importador"] || "Listado del Importador"}</h5>
                            <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                            </button>
                        </div>
                        <div class="modal-body">
                            ${window.RedaAlojamientoJson["Listado del Importador"] || "Listado del Importador"}
                        </div>
                        </div>
                    </div>
                </div>
            En cualquier otra parte del archivo javascript:
                alert(window.RedaAlojamientoJson["Contenido dinámico para Index Importadores ha sido cargado y el modal está listo"] || "Contenido dinámico para Index Importadores ha sido cargado y el modal está listo.");
Y las traducciones ya existentes con el archivo php (que ya no seguirán haciéndose con el archivo php) se crearon así:
La clave lo más parecido al texto del mensaje, unidas por guión bajo, sin acentos y sin carácteres especiales. Ejemplo:
'este_es_un_mensaje_con_acento_informacion_y_caracteres_especiales' => 'Este es un mensaje con acento información y caracteres especiales !!!!'
En los archivos html se aplicaron así:
<label for="nombre">{{ __('reda-alojamiento::messages.general.nombre_descripcion') }} <span class="text-danger">*</span></label>
En los archivos Javascript, se usaron así:
const mensajeErrorBase = window.RedaAlojamiento?.general?.error_en_el_servidor_de_Torbian || 'Error en el servidor de Torbian';
Y en los archivos php, se codificaron así:
'mensaje_usuario' => __('reda-alojamiento::messages.general.experiencia_eliminada_con_exito'),
Y en cada vista .blade se colocó este script en la sección 'validation_script':
    <script>window.RedaTrans = @json(__('reda-alojamiento::messages'));</script>
Cuando se modifique un código existente y se encuentre con una traducción que está en packages/Reda/RedaAlojamiento/resources/lang/es/messages.php se debe crear esas traducciones en es.json y ya no usar la de message.php, así poco a poco se van a ir sustituyendo las traducciones de message.php por las de es.json.


## Entorno de Trabajo: PC Local, IDE Cloud Shell Editor y Servidor VESTA DE DESARROLLO (REGLA CRÍTICA MANDATORIA)
- **El entorno de Cloud Shell Editor es EXCLUSIVAMENTE un repositorio para archivos fuente:**
  - Este entorno se utiliza únicamente para crear, modificar, inspeccionar y mantener el **código fuente** (`.php`, `.js`, `.scss`, `.blade.php`, `.json`, `.md`).
  - **ESTRICTAMENTE PROHIBIDO COMPILAR O MINIFICAR EN CLOUD SHELL:** La IA NUNCA debe ejecutar comandos de compilación como `npm run dev`, `npm run prod`, `npx mix`, `webpack`, `compilar.sh` ni generar o modificar manualmente archivos minificados (`.min.js`, `.min.css`). Los archivos minificados no se generan ni se guardan aquí.
  - **ESTRICTAMENTE PROHIBIDO EJECUTAR COMANDOS ARTISAN O DE BASE DE DATOS EN CLOUD SHELL:** La IA NUNCA debe ejecutar `php artisan ...` (como `php artisan migrate`, seeders, optimizaciones, tests, o levantamiento de servidores). En Cloud Shell las migraciones solo se redactan, nunca se ejecutan.
- **El Servidor Vesta de Desarrollo es el ÚNICO lugar para compilar, migrar y realizar pruebas:**
  - Los archivos creados o modificados en Cloud Shell se suben vía FTP al servidor Vesta mediante los scripts `subir.sh` o `subir_archivos_puntuales.sh`.
  - En el servidor Vesta es donde se compilan y minifican los assets ejecutando `./compilar.sh` (o `sudo -u appvac npm run prod`).
  - En el servidor Vesta es donde se ejecutan las migraciones y comandos artisan:
    `sudo -u appvac php8.2 artisan migrate`
  - La IA no tiene acceso al servidor Vesta. Es el usuario quien accede remotamente a Vesta para subir archivos, compilar, migrar y realizar las pruebas de funcionamiento.
- **PROHIBIDO EJECUTAR LOS SCRIPTS DE SUBIDA:**
  - La IA NUNCA debe ejecutar `./subir.sh` ni `./subir_archivos_puntuales.sh`.
  - La IA NUNCA debe modificar `subir.sh`.
  - Se permite modificar exclusivamente la lista de rutas de `subir_archivos_puntuales.sh`, siguiendo la regla mandatoria de sincronización indicada en «Subida de archivos al servidor Vesta y Manejo de Scripts». No se debe alterar la lógica restante del script.
- **PROTOCOLO MANDATORIO PARA EJECUCIÓN DE COMANDOS (SUGERIR Y DETENER):**
  - La IA NUNCA debe ejecutar directamente comandos como `php artisan ...`, `npm run ...`, `./compilar.sh`, `composer ...` ni comandos de sistema en el servidor.
  - La IA SIEMPRE debe **sugerir al usuario por escrito** el comando exacto que debe ejecutar (por ejemplo: *"Por favor, ejecute en el servidor Vesta: `sudo -u appvac php8.2 artisan migrate`"* o *"Por favor ejecute `./compilar.sh`"*).
  - La IA debe **DETENER su respuesta** en ese punto exacto, indicando al usuario que ejecute el comando y esperando a que el usuario lo realice y confirme la acción para poder reactivar y continuar con el siguiente paso del proceso.

## Escribir en el log de Laravel
Hacerlo de esta manera:
    Agregar al inicio:
        use Illuminate\Support\Facades\Log;
    Para vectores u objeto
        Log::info("Contenido de datosUsuarioConectado: " . print_r($datosUsuarioConectado, true));
    Para string o cualquier otro valor:
        Log::error("...");

## Interacción con la IA y Modo de Trabajo Autónomo
- **Ejecución Autónoma y Directa de Cambios:** Cuando el usuario solicite realizar cualquier cambio, ajuste o nueva funcionalidad, la IA debe trabajar de forma autónoma e independiente, aplicando las modificaciones y creando el código necesario de manera automática y directa en los archivos del proyecto, **SIN hacer pausas intermedias** ni detenerse a pedir que el usuario acepte o rechace el código paso a paso.
- **Punto de Control Progresivo:** Durante el desarrollo, la IA registrará en tiempo real el avance y los archivos modificados en `previo_cambios_realizados.md` como salvaguarda ante cortes imprevistos de energía o internet.
- **Documentación Completa Obligatoria:** Al finalizar todos los cambios de la solicitud, la IA debe cumplir obligatoriamente con la documentación en:
  1. Cabeceras y funciones de los archivos creados o modificados en el plugin.
  2. `manual_tecnico_plugin_reda_alojamiento.md` (resumen técnico de cada archivo y función).
  3. `LOG_DESARROLLO_REDA.md` (registro de la sesión con fecha, archivos intervenidos y detalles técnicos).
- **Reporte Final Detallado y Pedagógico:** Una vez aplicados todos los cambios y completada la documentación, la IA debe entregar al usuario un informe final claro, pedagógico y exhaustivo que incluya:
  1. Rutas exactas de todos los archivos creados o modificados.
  2. Resumen técnico y pedagógico detallado de las soluciones implementadas y del código nuevo/modificado.
  3. Instrucciones precisas de los pasos siguientes a realizar por el usuario en el servidor Vesta de desarrollo (subida vía FTP con `subir.sh` o `subir_archivos_puntuales.sh`, comandos de compilación `./compilar.sh` o migraciones con `sudo -u appvac php8.2 artisan migrate` si aplican).

## Manipulación de imágenes
Para la manipulación de imágenes en las vistas se usará el script:
<script type="text/javascript" src="{{ asset('public/js/reda/general/reda-general-media.min.js?v=' . time()) }}"></script>
Y el controlador:
packages/Reda/RedaAlojamiento/src/Http/Controllers/General/MediaController.php

## Íconos personalizados .svg
Para cualquier ícono personalizado .svg que se requiera crear en el plugin packages/Reda/RedaAlojamiento se debe crear el respectivo archivo .svg en packages/Reda/RedaAlojamiento/resources/js/general/iconos e importar en el archivo .js que lo vaya a usar

## Paginación en el BACKEND
Siempre que se cree una lista debe usarse la paginación de 10 en 10 en el controlador y en la vista con sus respectivos controles de paginación en la parte de abajo
Cuando se haga clic o se toquen los botones de control de paginación hacia atrás o hacia adelante de debe mostrar una animación de "Espera" hasta que responda el servidor
Para los controldes de paginación "admin" en el backend se creó: packages/Reda/RedaAlojamiento/resources/views/admin/general/paginacion.blade.php
Para los controles de paginación en el dashboard del usuario se creó: packages/Reda/RedaAlojamiento/resources/views/general/paginacion.blade.php
En todas las vistas de índice, listados se deben mostrar los controles de paginación indistintamente si existen más de 10 elementos en ese listado. Si por ejemplo en un listado hasta ahora hay guardado en la base 5 elementos que está por debajo del 10 estandar, igual se muestren los controles de paginación pero deshabilitado porque realmente no hay nada que paginear

## Paginación en el frontend
En el frontend se crearán carruseles para mostrar los elementos de una lista
Se deben mostrar los primeros 10 elementos de la lista
Para la vista de escritorio el carrusel tendrá dos controles en la parte superior derecha para avanzar o retroceder en la lista
En la vista del celular se desplazará se desplazará el carrusel desplazándose con el dedo
En el frontend no tendrá botones de controles de paginación en la vista de celular y tampoco en la de escritorio, sino que después de mostrar los primeros 10 elementos de la lista o si son menos de 10 los que existan, se creará un último elemento con una collage de fotos explotado con algunas de las imágenes de la lista. Y abajo dirá "Ver todos" o "Ver todas" según el caso. Al hacer clic o tocar en Ver todos se abrirá un modal que mostrará los primeros 10 elementos de la lista. Al paginear en el modal y llegar al final de la lista se mostrará una animación y se enviará una petición ajax para traer los siguientes 10 elementos los cuales se agregarán al final de la lista y así cada vez que se llegue al final de lista. Osea se irá creando un listado infinito.
Cuando una vista de escritorio o celular tenga varios carruseles, deben ser independientes uno de otro. Lo que se esté manipulando en un carrusel no tiene que afectar los otros carruseles

## Creación de nuevas vistas
Cuando se cree una nueva vista, se debe:
Crear el modelo si aplica
Crear y ejecutar la migración si aplica
Crear el archivo blade
Crear el archivo javascript correspondiente
Agregar el archivo para su compilación en webpack.mix.js
Agregar al final del archivo blade la dirección del archivo Javascript minificado
Crear la ruta en el archivo web.php si aplica
Crear la acción en el controlador

## Procesos de cambios masivos
Cuando se requiera hacer un cambio masivo en la aplicación se deben ignorar los archivos que en su nombre contenga la palabra "copy" o "copia" u "original"

## Formatos numéricos PHP
Para los formatos numéricos en php se usará packages/Reda/RedaAlojamiento/src/Helpers/helpers.php

## Animación de espera en el frontend
Se debe usar packages/Reda/RedaAlojamiento/resources/js/general/notificaciones.js para la animación de espera en el frontend ya sea en el dashboard del usuario o en cualquier vista en el frontend a la que tenga el usuario común indistintamente si ha hecho login o no

## Subida de archivos al servidor Vesta de Desarrollo y Manejo de Scripts (REGLA MANDATORIA)
- Los archivos se suben vía FTP al servidor Vesta de Desarrollo para sus respectivas pruebas mediante los scripts `subir.sh` y `subir_archivos_puntuales.sh`.
- **PROHIBIDO EJECUTAR LOS SCRIPTS:** La IA NUNCA debe ejecutar `./subir.sh` ni `./subir_archivos_puntuales.sh`, y nunca debe modificar `subir.sh`. En `subir_archivos_puntuales.sh` solo se permite actualizar la lista de rutas descrita a continuación; no se debe cambiar ninguna otra parte del script.
- **Sincronización obligatoria de `subir_archivos_puntuales.sh`:**
  - En cada solicitud que produzca cambios de archivos, actualizar la lista para que contenga únicamente las rutas relativas de los archivos creados o modificados en esa solicitud que deban subirse a Vesta. Eliminar las rutas de solicitudes anteriores y agregar todas las rutas aplicables de la solicitud actual.
  - Incluir los archivos de documentación y control creados o modificados fuera de `documentacion-torbian-2`, como `LOG_DESARROLLO_REDA.md`, `manual_tecnico_plugin_reda_alojamiento.md`, `previo_cambios_realizados.md` y `lista_archivos_aplicacion.md`. No incluir archivos contenidos en `documentacion-torbian-2`.
  - Si la solicitud no produce archivos que deban subirse a Vesta, indicar `Ninguno` según el formato que ya admite el script. Mantener las demás exclusiones de seguridad, como credenciales y archivos de entorno.
  - Mantener intactos el resto del script y su formato. Antes de finalizar, comprobar que cada ruta incluida corresponde a un archivo realmente creado o modificado en la solicitud actual.
- **Actualización obligatoria de `lista_archivos_aplicacion.md`:**
  - Cada vez que se cree un archivo dentro de `packages/Reda/RedaAlojamiento` o se modifique un archivo del proyecto original, agregar su ruta relativa en la sección que corresponda a su clasificación existente.
  - Conservar las categorías y el formato actuales, evitar duplicados y verificar que cada ruta nueva o modificada aparezca en la categoría correcta. Se debe evitar modificar archivos originales, pero si es necesario hacerlo, su ruta debe registrarse.
- Estas dos actualizaciones son prioritarias y obligatorias al finalizar cada solicitud de cambios: el manifiesto identifica los archivos que se subirán a Vesta y el inventario debe reflejar la estructura vigente de la aplicación.
- **SUGERIR COMANDOS Y PAUSAR LA RESPUESTA:** Cuando se requiera ejecutar algún comando (`php artisan ...`, `npm run ...`, `./compilar.sh`, migraciones, etc.):
  - La IA NUNCA debe ejecutarlos directamente.
  - La IA debe escribir en la respuesta la sugerencia explícita para que el usuario lo ejecute (por ejemplo: "Por favor ejecute en el servidor Vesta: `sudo -u appvac php8.2 artisan migrate`" o "Por favor ejecute `./compilar.sh`").
  - La IA debe **DETENER su respuesta** en ese punto y esperar a que el usuario confirme la ejecución antes de continuar con el siguiente paso.

## Documentación archivos del plugin
Todos los archivos que se creen dentro del plugin packages/Reda/RedaAlojamiento deben documentarse al inicio del archivo. Crear un resumen de lo que hace el archivo. Así también cada función que contenga ese archivo debe documentarse
Además de documentar individualmente cada archivo, cada vez que se cree un archivo en el plugin packages/Reda/RedaAlojamiento se debe agregar un resumen de la documentación de ese archivo en manual_tecnico_plugin_reda_alojamiento.md : Se coloca la ruta y el nombre del archivo como un título y luego dejando una sangría se coloca el resumen.
Si es un archivo que fue creado en el pasado, antes de implementar esta directriz y no tiene ninguna documentación al inicio del archivo y tampoco están documentadas sus funciones (en caso de que tenga funciones) entonces proceder a documentar el archivo y sus funciones y además agregar la documentación de ese archivo en el manual_tecnico_plugin_reda_alojamiento.md
Si se modifica el archivo se debe modificar tanto el resumen que se hace directamente en el archivo como el resumen en el archivo manual_tecnico_plugin_reda_alojamiento.md
Si se modifica alguna función de un archivo Javascript o Php también debe actualizarse la documentación de la función 
