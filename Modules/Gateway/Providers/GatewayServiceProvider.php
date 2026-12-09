<?php

namespace Modules\Gateway\Providers;

use Illuminate\Support\ServiceProvider;
use Modules\Gateway\Entities\GatewayHandler;
use Modules\Gateway\Facades\GatewayHandler as FacadesGatewayHandler;
use Modules\Gateway\Services\GatewayHelper;

class GatewayServiceProvider extends ServiceProvider
{
    /**
     * Register the service provider.
     *
     * @return void
     */
    public function register()
    {
        $this->app->bind('GatewayHelper', function () {
            return new GatewayHelper;
        });
        $this->app->bind('GatewayHandler', function () {
            return new GatewayHandler;
        });

        FacadesGatewayHandler::registerAllMethods();

        $this->registerReceiptsDisk();
    }

    // INICIO PLUGIN REDA
    /**
     * Define el disco de comprobantes de los pagos manuales si el proyecto no lo configuró.
     * Usa la misma carpeta habitual de cargas de reservas (public/uploads/booking) que el resto del sistema.
     *
     * @return void
     */
    protected function registerReceiptsDisk()
    {
        if (config('filesystems.disks.comprobantes_privados') !== null) {
            return;
        }

        config(['filesystems.disks.comprobantes_privados' => [
            'driver' => 'local',
            'root' => public_path('uploads/booking'),
            'visibility' => 'public',
            'throw' => true,
            'permissions' => [
                'file' => ['public' => 0644, 'private' => 0600],
                'dir' => ['public' => 0755, 'private' => 0700],
            ],
        ]]);
    }
    // FIN PLUGIN REDA
}
