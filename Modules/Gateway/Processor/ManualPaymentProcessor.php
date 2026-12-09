<?php

namespace Modules\Gateway\Processor;

use Modules\Gateway\Contracts\ManualPaymentContext;
use Modules\Gateway\Contracts\ManualPaymentProcessorInterface;
use Modules\Gateway\Contracts\PaymentProcessorInterface;
use Modules\Gateway\Entities\Gateway;
use Modules\Gateway\Services\ManualPayments\AmountConverter;
use Modules\Gateway\Services\ManualPayments\BookingPaymentContext;
use Modules\Gateway\Services\ManualPayments\ReceiptStorage;
use RuntimeException;

/**
 * Base de los procesadores de pagos de confirmación manual (Pago Móvil, Binance USDT, etc.).
 *
 * Cada addon conserva su propio procesador (resuelto por GatewayHandler con su alias real) y solo define
 * su alias, su clase de respuesta y los datos del destinatario. Esta clase aporta el flujo común:
 * comprobar que el medio está activo, calcular el monto esperado en el servidor, guardar los comprobantes
 * y devolver una respuesta pendiente de confirmación. Nunca marca el pago como realizado.
 */
abstract class ManualPaymentProcessor implements PaymentProcessorInterface, ManualPaymentProcessorInterface
{
    /**
     * Clase de respuesta propia del medio de pago (subclase de ManualPaymentResponse).
     *
     * @return string
     */
    abstract protected function responseClass(): string;

    /**
     * Datos del destinatario que se guardan junto al pago, como lista de ['label' => , 'value' => ].
     * Se leen siempre de la configuración del servidor, nunca de la petición.
     *
     * @param object $settings Configuración guardada del medio de pago
     * @return array
     */
    abstract protected function recipientSnapshot(object $settings): array;

    /**
     * Reglas de validación del formulario: mensaje al anfitrión y comprobantes (JPG, PNG, WEBP y PDF).
     *
     * @return array
     */
    public function validationRules(): array
    {
        return array_merge(
            ['note' => ['required', 'string', 'max:10000']],
            ReceiptStorage::rules('attachment')
        );
    }

    /**
     * Contexto de cobro. Por defecto es el de una reserva; otros cobros pueden sustituirlo.
     *
     * @return ManualPaymentContext
     */
    protected function context(): ManualPaymentContext
    {
        return BookingPaymentContext::fromSession();
    }

    /**
     * Procesa el envío del comprobante y devuelve la respuesta pendiente de confirmación.
     *
     * @param \Illuminate\Http\Request $request
     * @return \Modules\Gateway\Response\ManualPaymentResponse
     * @throws RuntimeException Si el medio no está activo o su divisa no está disponible
     */
    public function pay($request)
    {
        $gateway = Gateway::where('alias', $this->gatewayAlias())->first();
        if (!$gateway || !$gateway->status) {
            throw new RuntimeException(__('Payment method not available.'));
        }

        $payload = $this->buildPayload($gateway, $this->context());
        $payload['receipts'] = (new ReceiptStorage)->store($request->file('attachment') ?? []);

        $responseClass = $this->responseClass();

        return new $responseClass($payload, $request->input('note'));
    }

    /**
     * Divisa activa del medio de pago. Por defecto es la que el administrador eligió (`currency_id` guardado);
     * los medios con divisa fija (por ejemplo Binance en USD) sobrescriben este método.
     *
     * @param object $settings Configuración guardada del medio de pago
     * @return \App\Models\Currency|null
     */
    protected function resolveCurrency(object $settings)
    {
        return (new AmountConverter)->activeCurrency($settings->currency_id ?? null);
    }

    /**
     * Calcula en el servidor el monto esperado y reúne los datos de trazabilidad del pago.
     *
     * @param Gateway $gateway Fila del medio de pago
     * @param ManualPaymentContext $context Contexto de cobro
     * @return array
     * @throws RuntimeException Si la divisa configurada ya no existe o está inactiva
     */
    protected function buildPayload(Gateway $gateway, ManualPaymentContext $context): array
    {
        $settings = $gateway->data;
        $currency = $this->resolveCurrency($settings);
        if (!$currency) {
            throw new RuntimeException(__('The currency of this payment method is not available.'));
        }

        return [
            'gateway_alias' => $this->gatewayAlias(),
            'gateway_id' => $gateway->id,
            'gateway_name' => $gateway->name,
            'base_amount' => $context->amount(),
            'base_currency_code' => $context->sourceCurrencyCode(),
            'currency_id' => $currency->id,
            'currency_code' => $currency->code,
            'rate_used' => (float) $currency->rate,
            'expected_amount' => $context->amountIn($currency->code),
            'recipient_snapshot' => $this->recipientSnapshot($settings),
        ];
    }
}
