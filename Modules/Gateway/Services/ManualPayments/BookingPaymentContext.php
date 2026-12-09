<?php

namespace Modules\Gateway\Services\ManualPayments;

use App\Http\Helpers\Common;
use Illuminate\Support\Facades\Session;
use Modules\Gateway\Contracts\ManualPaymentContext;
use RuntimeException;

/**
 * Contexto de cobro de una reserva, construido siempre en el servidor desde los datos de la sesión
 * de pago (la misma lista de precios que usa PaymentController al guardar la reserva).
 * El cliente nunca envía el monto.
 */
class BookingPaymentContext implements ManualPaymentContext
{
    private object $priceList;
    private string $sourceCode;
    private AmountConverter $converter;

    public function __construct(object $priceList, string $sourceCode, AmountConverter $converter)
    {
        $this->priceList = $priceList;
        $this->sourceCode = $sourceCode;
        $this->converter = $converter;
    }

    /**
     * Construye el contexto desde la sesión de pago activa.
     *
     * @return self
     * @throws RuntimeException Si no hay datos de compra en la sesión
     */
    public static function fromSession(): self
    {
        $priceList = Session::get('payment_price_list');

        if (!is_object($priceList) || !isset($priceList->total)) {
            throw new RuntimeException(__('Purchase data not found.'));
        }

        return new self($priceList, (string) Common::getCurrentCurrencyCode(), new AmountConverter);
    }

    public function amount(): float
    {
        return (float) $this->priceList->total;
    }

    public function sourceCurrencyCode(): string
    {
        return $this->sourceCode;
    }

    public function amountIn(string $targetCurrencyCode): float
    {
        return $this->converter->convertViaDefault($this->amount(), $this->sourceCode, $targetCurrencyCode);
    }
}
