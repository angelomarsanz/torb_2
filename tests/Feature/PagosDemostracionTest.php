<?php

/** Verifica la transición de sesiones de demostración y la protección de la ruta de pago. */

namespace Tests\Feature;

use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Reda\RedaAlojamiento\Http\Controllers\General\PasarelaPagoController;
use Reda\RedaAlojamiento\Http\Controllers\General\RedaPaymentController;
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

    /** Un formulario antiguo no se procesa con datos bancarios ficticios. */
    public function test_redirige_un_pago_de_demostracion_anterior(): void
    {
        session(['reda_metodo_pago_demo' => 'pago_movil', 'payment_method' => 'directbanktransfer', 'payment_property_id' => 42]);
        $respuesta = (new PasarelaPagoController())->makePayment(Request::create('/gateway/pay/directbanktransfer/complete', 'POST'));
        $this->assertSame(url('payments/book/42'), $respuesta->getTargetUrl());
        $this->assertSame('alert-danger', session('alert-class'));
        $this->assertNotEmpty(session('message'));
        $this->assertSame('pago_movil', session('reda_metodo_pago_demo'));
    }

    /** La transferencia normal conserva la validación del comprobante sin exigir la casilla retirada. */
    public function test_transferencia_real_no_exige_aceptacion_de_demostracion(): void
    {
        session()->forget('reda_metodo_pago_demo');
        session(['payment_method' => 'directbanktransfer']);
        $peticion = Request::create('/gateway/pay/directbanktransfer/complete', 'POST', ['note' => 'Prueba']);
        try {
            (new PasarelaPagoController())->makePayment($peticion);
            $this->fail('Se esperaba el rechazo por falta de comprobante.');
        } catch (ValidationException $error) {
            $this->assertArrayHasKey('attachment', $error->errors());
            $this->assertArrayNotHasKey('reda_acepto_demostracion', $error->errors());
        }
    }
}
