<?php

namespace Modules\Gateway\Views;

use App\Http\Controllers\PaymentController;
use Modules\Gateway\Contracts\PaymentViewInterface;
use Modules\Gateway\Entities\Gateway;
use Modules\Gateway\Services\ManualPayments\AmountConverter;
use Modules\Gateway\Services\ManualPayments\BookingPaymentContext;

/**
 * Base de las vistas de pago de los medios de confirmación manual.
 *
 * Cada addon conserva su propia clase View (resuelta por GatewayHandler) y solo indica su alias y su
 * plantilla Blade. Esta clase prepara los datos comunes: configuración del medio leída en el servidor,
 * datos de la reserva y la tarjeta del monto a pagar calculada con las tasas de Ajustes > Divisas.
 */
abstract class ManualPaymentView implements PaymentViewInterface
{
    /**
     * Alias del gateway (nombre del módulo en minúsculas).
     *
     * @return string
     */
    abstract protected static function gatewayAlias(): string;

    /**
     * Nombre de la plantilla Blade del addon (por ejemplo 'pagomovil::pay').
     *
     * @return string
     */
    abstract protected static function viewName(): string;

    /**
     * Datos adicionales propios del addon para su plantilla (banco, QR, logo, etc.).
     * Se calculan siempre desde la configuración guardada en el servidor.
     *
     * @param object $settings Configuración guardada del medio de pago
     * @return array
     */
    protected static function extraViewData(object $settings): array
    {
        return [];
    }

    /**
     * Divisa activa del medio de pago. Por defecto es la elegida por el administrador (`currency_id`);
     * los medios con divisa fija sobrescriben este método.
     *
     * @param object $settings Configuración guardada del medio de pago
     * @return \App\Models\Currency|null
     */
    protected static function resolveCurrency(object $settings)
    {
        return (new AmountConverter)->activeCurrency($settings->currency_id ?? null);
    }

    /**
     * Muestra la pantalla de pago del medio manual.
     *
     * @param string|null $key
     * @return \Illuminate\Contracts\View\View|\Illuminate\Http\RedirectResponse
     */
    public static function paymentView($key = null)
    {
        $gateway = Gateway::where('alias', static::gatewayAlias())->first();
        if (!$gateway || !$gateway->status) {
            return back()->withErrors(['error' => __('Payment method not available.')]);
        }

        try {
            $converter = new AmountConverter;
            $currency = static::resolveCurrency($gateway->data);
            if (!$currency) {
                return back()->withErrors(['error' => __('The currency of this payment method is not available.')]);
            }

            $data = (object) (new PaymentController)->getDataForBooking();
            $expected = BookingPaymentContext::fromSession()->amountIn($currency->code);
        } catch (\Exception $e) {
            return back()->withErrors(['error' => __('Purchase data not found.')]);
        }

        return view(static::viewName(), array_merge(static::extraViewData($gateway->data), [
            'data' => $data,
            'gateway' => $gateway,
            'settings' => $gateway->data,
            'title' => $gateway->name,
            'payCurrency' => $currency,
            'amountToPay' => $converter->format($expected, $currency),
        ]));
    }

    /**
     * Respuesta adicional del pago (instrucciones del medio).
     *
     * @param string|null $key
     * @return array
     */
    public static function paymentResponse($key)
    {
        return ['instruction' => Gateway::where('alias', static::gatewayAlias())->value('instruction')];
    }
}
