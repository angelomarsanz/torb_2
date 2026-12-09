<?php

/** Conserva el flujo de pasarelas y registra comprobantes de los pagos manuales sin adjuntarlos al chat. */
namespace Reda\RedaAlojamiento\Http\Controllers\General;

use App\Models\Bookings;
use App\Models\Messages;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Modules\Gateway\Contracts\ManualPaymentProcessorInterface;
use Modules\Gateway\Http\Controllers\GatewayController;
use Modules\Gateway\Facades\GatewayHandler;
use Modules\Gateway\Response\ManualPaymentResponse;
use Modules\Gateway\Services\ManualPayments\PaymentRecorder;
use Modules\Gateway\Services\ManualPayments\PendingPaymentGuard;
use Modules\Gateway\Services\ManualPayments\ReceiptStorage;
use Reda\RedaAlojamiento\Models\MensajePago;
use Reda\RedaAlojamiento\Models\Disputa\MensajeMetadata;
use Reda\RedaAlojamiento\Services\ProcesadorTransferenciaPrivada;
use RuntimeException;
use Throwable;

class PasarelaPagoController extends GatewayController
{
    /**
     * Valida el envío de cualquier pago de confirmación manual (module.json "offline": true) antes de
     * que el procesador guarde archivos: sin pago pendiente duplicado y con las reglas del procesador.
     * Cada medio resuelve su propio procesador mediante GatewayHandler (que comprueba que el medio esté activo);
     * DirectBankTransfer conserva su regla de imagen.
     */
    public function makePayment(Request $solicitud)
    {
        if (session()->has('reda_metodo_pago_demo')) {
            return redirect(url('payments/book', session('payment_property_id')))
                ->with('alert-class', 'alert-danger')
                ->with('message', __('Los métodos de pago han cambiado. Seleccione nuevamente un método de pago.'));
        }
        $alias = session('payment_method');
        $esPagoManual = isOfflineGateway($alias) && moduleAvailable($alias);
        if ($esPagoManual) {
            $idReserva = session('payment_booking_id');
            $reservaExistente = $idReserva ? Bookings::find($idReserva) : null;
            if ($reservaExistente && (new PendingPaymentGuard)->hasPending($reservaExistente)) {
                return redirect('trips/active')
                    ->with('alert-class', 'alert-danger')
                    ->with('message', __('You already submitted a payment for this booking. Please wait for the administrator to confirm it.'));
            }

            $procesador = GatewayHandler::getProcessor($alias);
            if ($procesador instanceof ManualPaymentProcessorInterface) {
                $reglas = $procesador->validationRules();
            } else {
                $reglas = [
                    'note' => ['required', 'string', 'max:10000'],
                    'attachment' => ['required', 'array', 'min:1'],
                    'attachment.*' => ['required', 'image'],
                ];
            }
            $solicitud->validate($reglas);

            if ($alias === 'directbanktransfer') {
                GatewayHandler::registerMethodProcessor('directbanktransfer', ProcesadorTransferenciaPrivada::class);
            }
        }
        $respuesta = parent::makePayment($solicitud);
        if ($esPagoManual
            && session('alert-class') === 'alert-danger'
            && $respuesta instanceof \Illuminate\Http\RedirectResponse) {
            Log::error('La pasarela de pago manual devolvió un error al procesar el comprobante.');
            $respuesta->withInput($solicitud->only(['note']));
        }
        return $respuesta;
    }

    /**
     * Conserva el contexto que el núcleo elimina, registra el mensaje y la trazabilidad del pago manual,
     * y restaura la sesión si falla la transacción. En el éxito mantiene la limpieza de sesión del núcleo
     * y no altera las pasarelas automáticas.
     */
    public function getAllData($respuesta)
    {
        if (!isOfflineGateway($respuesta->payment_method->alias ?? null)) {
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
        try {
            $codigo = DB::transaction(function () use ($respuesta, $texto, $comprobantes, $idPropiedad, $idReserva) {
                // Se bloquea la reserva existente: dos envíos simultáneos no pueden registrar dos comprobantes.
                if ($idReserva) {
                    $reservaBloqueada = Bookings::whereKey($idReserva)->lockForUpdate()->first();
                    if ($reservaBloqueada && (new PendingPaymentGuard)->hasPending($reservaBloqueada)) {
                        throw new RuntimeException(__('You already submitted a payment for this booking. Please wait for the administrator to confirm it.'));
                    }
                }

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

                (new PaymentRecorder)->record($reserva, $this->datosTrazabilidad($respuesta, $reserva, $comprobantes));
                return $codigo;
            });
            return $codigo;
        } catch (Throwable $error) {
            session()->put($datosPago);
            // La transacción deshizo la reserva: los comprobantes guardados quedarían huérfanos.
            (new ReceiptStorage)->delete($comprobantes);
            Log::error('Error al registrar el mensaje de pago: ' . $error->getMessage());
            throw $error;
        }
    }

    /**
     * Reúne los datos de trazabilidad del pago manual. Los medios con respuesta propia (ManualPaymentResponse)
     * aportan monto esperado, divisa, tasa y destinatario; DirectBankTransfer registra solo lo que conoce.
     */
    private function datosTrazabilidad($respuesta, Bookings $reserva, array $comprobantes): array
    {
        if ($respuesta instanceof ManualPaymentResponse) {
            return $respuesta->payload();
        }

        return [
            'gateway_alias' => $respuesta->payment_method->alias,
            'gateway_id' => $respuesta->payment_method->id,
            'gateway_name' => $respuesta->payment_method->name,
            'base_amount' => $reserva->getRawOriginal('total'),
            'base_currency_code' => $reserva->currency_code,
            'receipts' => array_map(fn ($nombre) => ['name' => $nombre, 'mime' => null, 'size' => null], $comprobantes),
        ];
    }
}
