<?php

namespace Modules\BinanceUsdt\Processor;

use Modules\BinanceUsdt\Response\BinanceUsdtResponse;
use Modules\Gateway\Processor\ManualPaymentProcessor;
use Modules\Gateway\Services\ManualPayments\AmountConverter;

/**
 * Procesador de Binance - USDT. El flujo común (medio activo, monto en el servidor, comprobantes y
 * respuesta pendiente) está en ManualPaymentProcessor; aquí solo se define la identidad del medio
 * y su divisa fija (USD).
 */
class BinanceUsdtProcessor extends ManualPaymentProcessor
{
    public function gatewayAlias(): string
    {
        return 'binanceusdt';
    }

    protected function responseClass(): string
    {
        return BinanceUsdtResponse::class;
    }

    /**
     * La divisa de cobro es fija (USD) y se toma de Ajustes > Divisas; debe estar activa.
     *
     * @param object $settings Configuración guardada
     * @return \App\Models\Currency|null
     */
    protected function resolveCurrency(object $settings)
    {
        return (new AmountConverter)->activeCurrencyByCode(config('binanceusdt.currency_code'));
    }

    /**
     * Datos del destinatario que quedan registrados con el pago, leídos de la configuración del servidor.
     *
     * @param object $settings Configuración guardada
     * @return array Lista de ['label' => , 'value' => ]
     */
    protected function recipientSnapshot(object $settings): array
    {
        return [
            ['label' => 'Binance email', 'value' => (string) ($settings->email ?? '')],
            ['label' => 'Binance ID', 'value' => (string) ($settings->binance_id ?? '')],
            ['label' => 'Payment link', 'value' => (string) ($settings->pay_link ?? '')],
        ];
    }
}
