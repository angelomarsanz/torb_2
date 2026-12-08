<?php

namespace Modules\BinanceUsdt\Entities;

use Modules\BinanceUsdt\Scope\BinanceUsdtScope;
use Modules\Gateway\Entities\Gateway;

/**
 * Configuración de Binance - USDT: es la fila de `gateways` con alias binanceusdt.
 * `name` es el nombre que ve el cliente y `data` guarda el resto de campos en JSON.
 */
class BinanceUsdt extends Gateway
{
    protected $table = 'gateways';

    protected static function booted()
    {
        static::addGlobalScope(new BinanceUsdtScope);
    }
}
