<?php

namespace Modules\BinanceUsdt\Response;

use Modules\Gateway\Response\ManualPaymentResponse;

/**
 * Respuesta de Binance - USDT: siempre pendiente de confirmación administrativa.
 */
class BinanceUsdtResponse extends ManualPaymentResponse
{
    protected function gatewayAlias(): string
    {
        return 'binanceusdt';
    }

    public function getGateway(): string
    {
        return 'BinanceUsdt';
    }
}
