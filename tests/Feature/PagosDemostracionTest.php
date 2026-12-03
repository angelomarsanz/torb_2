<?php

/** Verifica los límites de entorno y las barreras de los métodos ficticios de pago. */

namespace Tests\Feature;

use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Reda\RedaAlojamiento\Http\Controllers\General\PasarelaPagoController;
use Reda\RedaAlojamiento\Http\Controllers\General\RedaPaymentController;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class PagosDemostracionTest extends TestCase
{
    /** La acción sobrescrita sigue protegida por KYC para nuevas reservaciones. */
    public function test_la_ruta_de_reserva_conserva_la_proteccion_kyc(): void
    {
        $ruta = $this->app['router']->getRoutes()->match(Request::create('/payments/create_booking', 'POST'));
        $this->assertSame(RedaPaymentController::class . '@createBooking', $ruta->getActionName());
        $this->assertContains('kyc.verificado:reserva_nueva', $ruta->middleware());
    }

    /** La bandera no puede habilitar la demostración en producción. */
    public function test_requiere_bandera_y_entorno_de_desarrollo(): void
    {
        config(['reda-alojamiento.pagos_demostracion_habilitados' => true]);
        $this->app['env'] = 'production';
        $this->assertFalse(RedaPaymentController::pagosDemostracionHabilitados());
        $this->app['env'] = 'development';
        $this->assertTrue(RedaPaymentController::pagosDemostracionHabilitados());
        config(['reda-alojamiento.pagos_demostracion_habilitados' => false]);
        $this->assertFalse(RedaPaymentController::pagosDemostracionHabilitados());
    }

    /** Los alias ficticios se rechazan antes del procesamiento en producción. */
    public function test_rechaza_pago_movil_ficticio_en_produccion(): void
    {
        $this->app['env'] = 'production';
        config(['reda-alojamiento.pagos_demostracion_habilitados' => true]);
        $peticion = Request::create('/payments/create_booking', 'POST', ['payment_method' => 'reda_pago_movil']);
        $this->expectException(HttpException::class);
        (new RedaPaymentController())->createBooking($peticion);
    }

    /** Una petición manipulada de Binance no alcanza el procesador ni crea una reserva. */
    public function test_binance_de_demostracion_no_procesa_pagos(): void
    {
        $this->app['env'] = 'development';
        config(['reda-alojamiento.pagos_demostracion_habilitados' => true]);
        $peticion = Request::create('/payments/create_booking', 'POST', ['payment_method' => 'reda_binance']);
        $peticion->setLaravelSession($this->app['session']->driver('array'));
        $this->app->instance('request', $peticion);
        $respuesta = (new RedaPaymentController())->createBooking($peticion);
        $this->assertTrue($respuesta->isRedirect());
        $this->assertTrue($peticion->session()->get('errors')->has('payment_method'));
        $this->assertFalse($peticion->session()->has('payment_method'));
    }

    /** Una sesión de prueba no puede completarse si el entorno cambia a producción. */
    public function test_no_completa_un_pago_de_prueba_en_produccion(): void
    {
        $this->app['env'] = 'production';
        config(['reda-alojamiento.pagos_demostracion_habilitados' => true]);
        session(['reda_metodo_pago_demo' => 'pago_movil', 'payment_method' => 'directbanktransfer']);
        $this->expectException(HttpException::class);
        (new PasarelaPagoController())->makePayment(Request::create('/gateway/pay/directbanktransfer/complete', 'POST'));
    }

    /** El comprobante de prueba no se procesa sin aceptar expresamente los datos ficticios. */
    public function test_exige_aceptar_la_advertencia_de_demostracion(): void
    {
        $this->app['env'] = 'development';
        config(['reda-alojamiento.pagos_demostracion_habilitados' => true]);
        session(['reda_metodo_pago_demo' => 'transferencia', 'payment_method' => 'directbanktransfer']);
        $peticion = Request::create('/gateway/pay/directbanktransfer/complete', 'POST', ['note' => 'Prueba']);
        try {
            (new PasarelaPagoController())->makePayment($peticion);
            $this->fail('Se esperaba el rechazo por falta de confirmación.');
        } catch (ValidationException $error) {
            $this->assertArrayHasKey('reda_acepto_demostracion', $error->errors());
        }
    }
}
