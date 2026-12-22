<?php

/**
 * Registra los servicios, rutas, vistas y middlewares del plugin Reda Alojamiento.
 * Integra mediaciones, protección de reservas y almacenamiento de comprobantes.
 */

// CAMBIO 1: Nuevo namespace del paquete
namespace Reda\RedaAlojamiento;

use Illuminate\Support\ServiceProvider;
use Reda\RedaAlojamiento\Http\Controllers\General\RedaInboxController;
use Reda\RedaAlojamiento\Http\Controllers\General\RedaPaymentController;
use Reda\RedaAlojamiento\Http\Controllers\General\RedaUsuarioController;
use Reda\RedaAlojamiento\Http\Controllers\General\RedaLoginController;
use Reda\RedaAlojamiento\Http\Controllers\General\PasarelaPagoController;
use Illuminate\Support\Facades\Route;

// CAMBIO 2: Nuevo nombre de la clase
class RedaAlojamientoServiceProvider extends ServiceProvider
{
    /**
     * Registra bindings en el contenedor.
     */
    public function register(): void
    {
        // Cargamos los helpers personalizados del paquete
        $helpersFile = __DIR__.'/Helpers/helpers.php';
        if (file_exists($helpersFile)) {
            require_once $helpersFile;
        }

        // CAMBIO 3: Nueva referencia al archivo de configuración
        $this->mergeConfigFrom(
            __DIR__.'/../config/reda-alojamiento.php', 'reda-alojamiento'
        );

        // Configuración del sistema KYC (verificación de identidad)
        $this->mergeConfigFrom(
            __DIR__.'/../config/kyc.php', 'kyc'
        );

        // Credenciales de Didit en config('services.didit') (valores desde .env), sin editar config/services.php
        $this->mergeConfigFrom(
            __DIR__.'/../config/didit.php', 'services.didit'
        );

        $this->app->singleton(\Reda\RedaAlojamiento\Services\Kyc\DiditService::class);
        $this->app->singleton(\Reda\RedaAlojamiento\Services\Kyc\KycDocumentoService::class);
        $this->app->singleton(\Reda\RedaAlojamiento\Services\Kyc\ValidadorKycManual::class);
        $this->app->singleton(\Reda\RedaAlojamiento\Services\Kyc\KycService::class);
        $this->app->singleton(\Reda\RedaAlojamiento\Services\Kyc\BloqueoKyc::class);
        $this->app->singleton(\Reda\RedaAlojamiento\Services\Kyc\ClasificadorOperacionKyc::class);
        $this->app->singleton(\Reda\RedaAlojamiento\Services\Kyc\NotificacionesKycService::class);

        // Disco privado de documentos de identidad (sin URL pública, permisos restrictivos). Solo se define si
        // el proyecto no lo configuró. Con KYC_RUTA_PRIVADA puede ubicarse fuera de la raíz web.
        if (!$this->app['config']->has('filesystems.disks.kyc_privado')) {
            $this->app['config']->set('filesystems.disks.kyc_privado', [
                'driver'      => 'local',
                'root'        => config('kyc.documentos.ruta') ?: storage_path('app/private/kyc'),
                'visibility'  => 'private',
                'throw'       => true,
                'permissions' => [
                    'file' => ['public' => 0600, 'private' => 0600],
                    'dir'  => ['public' => 0700, 'private' => 0700],
                ],
            ]);
        }

        // Se conserva el identificador existente; la carpeta habitual puede ser accesible por URL.
        $rutaAnterior = dirname(base_path()) . '/reda-comprobantes-privados';
        $configuracionComprobantes = $this->app['config']->get('filesystems.disks.comprobantes_privados');
        if ($configuracionComprobantes === null
            || (($configuracionComprobantes['driver'] ?? null) === 'local'
            && ($configuracionComprobantes['root'] ?? null) === $rutaAnterior)) {
            $this->app['config']->set('filesystems.disks.comprobantes_privados', [
                'driver' => 'local',
                'root' => public_path('uploads/booking'),
                'visibility' => 'public',
                'throw' => true,
                'permissions' => [
                    'file' => ['public' => 0644, 'private' => 0600],
                    'dir' => ['public' => 0755, 'private' => 0700],
                ],
            ]);
        }
    }

    /**
     * Registra servicios, rutas y observadores de mediaciones; integra la pasarela sin modificar el núcleo.
     */
    public function boot(): void
    {
        // Registrar observadores
        \App\Models\Messages::observe(\Reda\RedaAlojamiento\Observers\MensajeObserver::class);
        \App\Models\Bookings::observe(\Reda\RedaAlojamiento\Observers\ReservaObserver::class);
        \Reda\RedaAlojamiento\Models\Disputa\Disputa::observe(\Reda\RedaAlojamiento\Observers\DisputaHistorialObserver::class);

        $router = $this->app['router'];

        // Esto registra tu middleware con una prioridad alta
        $router->aliasMiddleware('reda.auth', \Reda\RedaAlojamiento\Http\Middleware\CheckPluginAuth::class);

        // Bloqueo KYC (Fase 6): middleware por acción y observadores de modelo como última barrera
        $router->aliasMiddleware(\Reda\RedaAlojamiento\Services\Kyc\AplicadorMiddlewareKyc::ALIAS, \Reda\RedaAlojamiento\Http\Middleware\EnsureKycVerified::class);
        // Datos de identidad (nombres y fecha de nacimiento) bloqueados en el perfil del usuario verificado
        $router->aliasMiddleware(\Reda\RedaAlojamiento\Http\Middleware\ProtegerDatosIdentidadKyc::ALIAS, \Reda\RedaAlojamiento\Http\Middleware\ProtegerDatosIdentidadKyc::class);
        // Datos de perfil (user_details) que el administrador corrige en admin/edit-customer/{id}
        $router->aliasMiddleware(\Reda\RedaAlojamiento\Http\Middleware\GuardarPerfilClienteAdmin::ALIAS, \Reda\RedaAlojamiento\Http\Middleware\GuardarPerfilClienteAdmin::class);
        \App\Models\Properties::observe(\Reda\RedaAlojamiento\Observers\BloqueoKycObserver::class);
        \App\Models\Bookings::observe(\Reda\RedaAlojamiento\Observers\BloqueoKycObserver::class);
        \Reda\RedaAlojamiento\Models\Experiencia\Experiencia::observe(\Reda\RedaAlojamiento\Observers\BloqueoKycObserver::class);
        \Reda\RedaAlojamiento\Models\Experiencia\ActividadExperiencia::observe(\Reda\RedaAlojamiento\Observers\BloqueoKycObserver::class);

        // Consulta reutilizable en vistas y políticas: @can('kyc-verificado')
        \Illuminate\Support\Facades\Gate::define('kyc-verificado', fn ($usuario) => $this->app->make(\Reda\RedaAlojamiento\Services\Kyc\KycService::class)->estaVerificado((int) $usuario->getAuthIdentifier()));

        // Inyectar assets y proteger las acciones restringidas después de iniciar la sesión web.
        if (!$this->app->runningInConsole()) {
            $this->app->make(\Illuminate\Contracts\Http\Kernel::class)->prependMiddlewareToGroup('web', \Reda\RedaAlojamiento\Http\Middleware\InjectPluginAssets::class);
            $this->app->make(\Illuminate\Contracts\Http\Kernel::class)->appendMiddlewareToGroup('web', \Reda\RedaAlojamiento\Http\Middleware\RestringirAccionesPorMediaciones::class);
        }

        // Carga las rutas base
        $this->loadRoutesFrom(__DIR__.'/../routes/web.php');

        // Rutas del KYC (webhook de Didit y endpoints del usuario)
        $this->loadRoutesFrom(__DIR__.'/../routes/kyc.php');

        // Políticas de autorización del KYC (propietario o administrador con manage_kyc)
        \Illuminate\Support\Facades\Gate::policy(\Reda\RedaAlojamiento\Models\Kyc\DocumentoKyc::class, \Reda\RedaAlojamiento\Policies\KycPolicy::class);
        \Illuminate\Support\Facades\Gate::policy(\Reda\RedaAlojamiento\Models\Kyc\SolicitudKyc::class, \Reda\RedaAlojamiento\Policies\KycPolicy::class);

        // Comando de consulta de respaldo del KYC y su programación cada 10 minutos
        if ($this->app->runningInConsole()) {
            $this->commands([
                \Reda\RedaAlojamiento\Console\Commands\KycSincronizarCommand::class,
                \Reda\RedaAlojamiento\Console\Commands\KycDepurarCommand::class,
                \Reda\RedaAlojamiento\Console\Commands\KycAuditarRutasCommand::class,
            ]);
        }

        $this->callAfterResolving(\Illuminate\Console\Scheduling\Schedule::class, function ($programador) {
            $programador->command('reda:kyc-sincronizar')->everyTenMinutes()->withoutOverlapping();
            $programador->command('reda:kyc-depurar')->dailyAt('03:30')->withoutOverlapping();
        });

        // Avisos del KYC (Fase 8): correo al usuario y alerta/correo a los administradores con manage_kyc.
        // Los eventos los emite KycService tras confirmar la transacción; el servicio nunca interrumpe el KYC.
        \Illuminate\Support\Facades\Event::listen(\Reda\RedaAlojamiento\Events\EstadoKycCambiado::class, [\Reda\RedaAlojamiento\Services\Kyc\NotificacionesKycService::class, 'alCambiarEstado']);
        \Illuminate\Support\Facades\Event::listen(\Reda\RedaAlojamiento\Events\CorreccionKycSolicitada::class, [\Reda\RedaAlojamiento\Services\Kyc\NotificacionesKycService::class, 'alSolicitarCorreccion']);
        \Illuminate\Support\Facades\Event::listen(\Reda\RedaAlojamiento\Events\CorreccionKycAtendida::class, [\Reda\RedaAlojamiento\Services\Kyc\NotificacionesKycService::class, 'alAtenderCorreccion']);
        \Illuminate\Support\Facades\Event::listen(\Reda\RedaAlojamiento\Events\VerificacionKycEliminada::class, [\Reda\RedaAlojamiento\Services\Kyc\NotificacionesKycService::class, 'alEliminarVerificacion']);

        // Carga las vistas con el nuevo namespace 'reda-alojamiento'
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'reda-alojamiento');

        // Colocamos el alias 'pasos' apuntando a la carpeta específica de los formularios
        $this->loadViewsFrom(__DIR__.'/../resources/views/experiencia/experiencias/formularios_de_pasos', 'pasos');

        // Carga las migraciones
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');

        // PUBLICACIÓN DE CONFIGURACIÓN
        $this->publishes([
            __DIR__.'/../config/reda-alojamiento.php' => config_path('reda-alojamiento.php'),
        ], 'reda-alojamiento-config');

        // Traducciones
        $this->loadTranslationsFrom(__DIR__.'/../resources/lang', 'reda-alojamiento');

        $this->publishes([
            __DIR__.'/../resources/lang' => resource_path('lang/vendor/reda-alojamiento'),
        ]);

        $this->loadJsonTranslationsFrom(__DIR__.'/../resources/lang');

        $this->publishes([
            __DIR__.'/../resources/lang' => resource_path('lang/vendor/reda-alojamiento'),
        ], 'reda-alojamiento-translations');

        /**
         * SOBRESCRITURA DE RUTAS ORIGINALES
         * Usamos el evento 'booted' para asegurar que nuestras rutas se registren AL FINAL,
         * o mejor aún, modificamos las existentes para asegurar prioridad absoluta.
         */
        $this->app->booted(function () {
            $router = $this->app['router'];
            $routes = $router->getRoutes();

            // 1. Sobrescribir Inbox y Mensajería (Búsqueda por URI o Acción)
            foreach ($routes as $route) {
                if ($route->uri() === 'gateway/pay/{gateway}/complete') {
                    $route->uses([PasarelaPagoController::class, 'makePayment']);
                }
                if ($route->uri() === 'gateway/pay/{gateway}/callback') {
                    $route->uses([PasarelaPagoController::class, 'paymentCallback']);
                }
                if ($route->uri() === 'payments/create_booking' && in_array('POST', $route->methods(), true)) {
                    $route->uses([RedaPaymentController::class, 'createBooking']);
                }
                // Sobrescribir por URI específica
                if ($route->uri() === 'inbox') {
                    $route->uses([RedaInboxController::class, 'index']);
                }
                if ($route->uri() === 'messaging/booking') {
                    $route->uses([RedaInboxController::class, 'message']);
                }
                if ($route->uri() === 'messaging/reply') {
                    $route->uses([RedaInboxController::class, 'messageReply']);
                }

                // 2. Sobrescribir Pago / Reserva (SECUESTRO AGRESIVO)
                // Buscamos CUALQUIER ruta que apunte al PaymentController@index original
                if (str_contains($route->getActionName(), 'App\Http\Controllers\PaymentController@index')) {
                    // Cambiamos el controlador al del plugin
                    $route->uses([\Reda\RedaAlojamiento\Http\Controllers\General\RedaPaymentController::class, 'index']);
                    
                    /**
                     * IMPORTANTE: Removemos los middlewares de restricción (guest/auth)
                     * para que nuestra lógica Reda pueda capturar el POST antes de redirigir.
                     */
                    $route->withoutMiddleware(['guest', 'guest:users', 'guest:admin', 'auth', 'reda.auth']);
                }

                // 3. Sobrescribir Registro y Confirmación de Correo (PLUGIN REDA)
                if ($route->uri() === 'create' && in_array('POST', $route->methods())) {
                    $route->uses([\Reda\RedaAlojamiento\Http\Controllers\General\RedaUsuarioController::class, 'create']);
                }

                if (str_contains($route->uri(), 'users/confirm_email') && in_array('GET', $route->methods())) {
                    $route->uses([\Reda\RedaAlojamiento\Http\Controllers\General\RedaUsuarioController::class, 'confirmEmail']);
                    $route->withoutMiddleware(['guest', 'guest:users', 'auth', 'reda.auth']);
                }

                // 4. Sobrescribir Autenticación (Login) para exigir correo confirmado
                if ($route->uri() === 'authenticate' && in_array('POST', $route->methods())) {
                    $route->uses([\Reda\RedaAlojamiento\Http\Controllers\General\RedaLoginController::class, 'authenticate']);
                }
            }

            // 5. Asignamos nombres a rutas de login si no los tienen
            foreach ($routes as $route) {
                if ($route->uri() === 'login' && !$route->getName()) {
                    $route->name('login');
                }
                if ($route->uri() === 'admin/login' && !$route->getName()) {
                    $route->name('admin.login');
                }
            }
        });

        // Bloqueo KYC por acción. Se registra al final de boot() para que su callback "booted" se ejecute DESPUÉS
        // de las sobrescrituras de rutas de arriba (p. ej. PaymentController@index -> RedaPaymentController@index)
        // y proteja la acción definitiva de cada ruta.
        $this->app->booted(function () {
            $this->app->make(\Reda\RedaAlojamiento\Services\Kyc\AplicadorMiddlewareKyc::class)->aplicar($this->app['router']);

            // El envío del formulario de perfil del usuario restituye los datos de identidad si está verificado
            foreach ($this->app['router']->getRoutes()->getRoutes() as $ruta) {
                if ($ruta->uri() === 'users/profile' && in_array('POST', $ruta->methods(), true)) {
                    $ruta->middleware(\Reda\RedaAlojamiento\Http\Middleware\ProtegerDatosIdentidadKyc::ALIAS);
                }

                if ($ruta->uri() === 'admin/edit-customer/{id}' && in_array('POST', $ruta->methods(), true)) {
                    $ruta->middleware(\Reda\RedaAlojamiento\Http\Middleware\GuardarPerfilClienteAdmin::ALIAS);
                }
            }
        });
    }
}
