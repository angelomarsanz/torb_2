<?php

/**
 * Configuración del addon Binance - USDT.
 * Medio de pago de confirmación manual: no usa la API de Binance ni pasarelas externas.
 * Se cobra siempre en USD (1 USDT = 1 USD): la divisa es fija y no la elige el administrador.
 */

return [
    'name' => 'BinanceUsdt',
    'alias' => 'binanceusdt',
    'logo' => 'Modules/BinanceUsdt/Resources/assets/logo.svg',
    'options' => [
        ['label' => __('Settings'), 'type' => 'modal', 'url' => 'binanceusdt.edit'],
    ],

    /**
     * Nombre visible predeterminado del medio de pago.
     */
    'default_name' => 'Binance - USDT',

    /**
     * Código de la divisa en la que se cobra (debe existir y estar activa en Ajustes > Divisas).
     * La tasa y el redondeo siguen siendo los de esa tabla; no hay tasas propias.
     */
    'currency_code' => 'USD',

    /**
     * Límites de la imagen del administrador (QR).
     */
    'images' => [
        'folder' => 'uploads/binanceusdt',
        'max_kilobytes' => 2048,
        'mimes' => 'jpg,jpeg,png,webp',
    ],

    'store_route' => 'binanceusdt.store',
];
