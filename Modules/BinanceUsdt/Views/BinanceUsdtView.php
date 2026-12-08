<?php

namespace Modules\BinanceUsdt\Views;

use Modules\Gateway\Services\ManualPayments\AdminImageStorage;
use Modules\Gateway\Services\ManualPayments\AmountConverter;
use Modules\Gateway\Views\ManualPaymentView;

/**
 * Vista de pago de Binance - USDT. Los datos del destinatario se leen siempre de la configuración
 * guardada en el servidor; el cliente no puede modificarlos.
 */
class BinanceUsdtView extends ManualPaymentView
{
    protected static function gatewayAlias(): string
    {
        return 'binanceusdt';
    }

    protected static function viewName(): string
    {
        return 'binanceusdt::pay';
    }

    protected static function resolveCurrency(object $settings)
    {
        return (new AmountConverter)->activeCurrencyByCode(config('binanceusdt.currency_code'));
    }

    /**
     * QR (solo si existe el archivo) y enlace de pago seguro (solo https) para la plantilla.
     *
     * @param object $settings Configuración guardada
     * @return array
     */
    protected static function extraViewData(object $settings): array
    {
        $link = (string) ($settings->pay_link ?? '');

        return [
            'payLink' => preg_match('/^https:\/\/\S+$/i', $link) ? $link : null,
            'qrUrl' => (new AdminImageStorage(config('binanceusdt.images.folder')))->url($settings->qr_image ?? null),
        ];
    }
}
