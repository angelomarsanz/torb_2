<?php

/** Conserva el flujo de pasarelas y registra comprobantes bancarios sin adjuntarlos al chat. */
namespace Reda\RedaAlojamiento\Http\Controllers\General;

use App\Models\Bookings;
use App\Models\BookingDetails;
use App\Models\Messages;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Modules\Gateway\Http\Controllers\GatewayController;
use Modules\Gateway\Facades\GatewayHandler;
use Reda\RedaAlojamiento\Models\MensajePago;
use Reda\RedaAlojamiento\Models\Disputa\MensajeMetadata;
use Reda\RedaAlojamiento\Services\ProcesadorTransferenciaPrivada;
use RuntimeException;
use Throwable;

class PasarelaPagoController extends GatewayController
{
    /** Valida la transferencia, registra el comprobante y conserva la nota al fallar el procesador. */
    public function makePayment(Request $solicitud)
    {
        if (session()->has('reda_metodo_pago_demo')) {
            abort_unless(RedaPaymentController::pagosDemostracionHabilitados(), 403);
        }
        if (session('payment_method') === 'directbanktransfer') {
            $reglas = [
                'note' => ['required', 'string', 'max:10000'],
                'attachment' => ['required', 'array', 'min:1'],
                'attachment.*' => ['required', 'image'],
            ];
            if (session()->has('reda_metodo_pago_demo')) {
                $reglas['reda_acepto_demostracion'] = ['required', 'accepted'];
            }
            $solicitud->validate($reglas);
            GatewayHandler::registerMethodProcessor('directbanktransfer', ProcesadorTransferenciaPrivada::class);
        }
        $respuesta = parent::makePayment($solicitud);
        if (session('payment_method') === 'directbanktransfer'
            && session('alert-class') === 'alert-danger'
            && $respuesta instanceof \Illuminate\Http\RedirectResponse) {
            Log::error('La pasarela bancaria devolvió un error al procesar el comprobante.');
            $respuesta->withInput($solicitud->only(['note', 'reda_acepto_demostracion']));
        }
        return $respuesta;
    }

    /**
     * Conserva el contexto que el núcleo elimina, registra el mensaje y restaura la sesión si falla la transacción.
     * Registra el método de demostración en el detalle de la reserva dentro de la misma transacción.
     * En el éxito mantiene la limpieza de sesión del núcleo y no altera otras pasarelas.
     */
    public function getAllData($respuesta)
    {
        if (($respuesta->payment_method->alias ?? null) !== 'directbanktransfer') {
            return parent::getAllData($respuesta);
        }

        $texto = trim((string) $respuesta->note);
        $comprobantes = is_string($respuesta->attachments) ? json_decode($respuesta->attachments, true) : null;
        if ($texto === '' || !is_array($comprobantes) || count($comprobantes) === 0) {
            throw new RuntimeException(__('No se pudo registrar el mensaje o el comprobante del pago.'));
        }

        $datosPago = session()->only([
            'payment_property_id',
            'payment_checkin',
            'payment_checkout',
            'payment_number_of_guests',
            'payment_booking_type',
            'payment_booking_status',
            'payment_booking_id',
        ]);
        $idPropiedad = $datosPago['payment_property_id'] ?? null;
        $idReserva = $datosPago['payment_booking_id'] ?? null;
        $metodoDemo = session('reda_metodo_pago_demo');
        if ($metodoDemo !== null && (!RedaPaymentController::pagosDemostracionHabilitados()
            || !in_array($metodoDemo, ['transferencia', 'pago_movil'], true))) {
            throw new RuntimeException(__('El método de pago de demostración no está disponible.'));
        }

        try {
            $codigo = DB::transaction(function () use ($respuesta, $texto, $comprobantes, $idPropiedad, $idReserva, $metodoDemo) {
                // La columna original solo admite 191 caracteres; el mensaje completo vive en el plugin.
                $respuesta->note = mb_substr($texto, 0, 191);
                $codigo = parent::getAllData($respuesta);
                $consulta = Bookings::where('code', $codigo)
                    ->where('user_id', Auth::id())
                    ->where('property_id', $idPropiedad);
                if ($idReserva) {
                    $consulta->whereKey($idReserva);
                }
                $reserva = $consulta->sole();

                if ($metodoDemo !== null) {
                    $detalle = BookingDetails::where('booking_id', $reserva->id)
                        ->where('field', 'reda_metodo_pago_demo')->first() ?? new BookingDetails();
                    $detalle->booking_id = $reserva->id;
                    $detalle->field = 'reda_metodo_pago_demo';
                    $detalle->value = $metodoDemo;
                    $detalle->save();
                }

                $mensaje = new Messages();
                $mensaje->property_id = $reserva->property_id;
                $mensaje->booking_id = $reserva->id;
                $mensaje->sender_id = $reserva->user_id;
                $mensaje->receiver_id = $reserva->host_id;
                $mensaje->message = $texto;
                $mensaje->type_id = 4;
                $mensaje->read = 0;
                $mensaje->save();
                MensajeMetadata::where('message_id', $mensaje->id)->update(['sender_type' => 'user']);

                MensajePago::create([
                    'reserva_id' => $reserva->id,
                    'mensaje_id' => $mensaje->id,
                    'texto' => $texto,
                    'comprobantes' => $comprobantes,
                ]);
                return $codigo;
            });
            session()->forget('reda_metodo_pago_demo');
            return $codigo;
        } catch (Throwable $error) {
            session()->put($datosPago);
            Log::error('Error al registrar el mensaje de pago: ' . $error->getMessage());
            throw $error;
        }
    }
}
