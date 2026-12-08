<?php

/**
 * Configuración del addon Pago Móvil (Venezuela, Bs).
 * Medio de pago de confirmación manual: no usa APIs bancarias ni pasarelas externas.
 */

return [
    'name' => 'PagoMovil',
    'alias' => 'pagomovil',
    'logo' => 'Modules/PagoMovil/Resources/assets/logo.svg',
    'options' => [
        ['label' => __('Settings'), 'type' => 'modal', 'url' => 'pagomovil.edit'],
    ],

    /**
     * Nombre visible predeterminado del medio de pago.
     */
    'default_name' => 'Pago Móvil',

    /**
     * Bancos venezolanos (código de 4 dígitos asignado por el BCV => nombre), públicos y privados.
     * El Pago Móvil identifica al banco por este código. Fuente: catálogo vigente verificado en
     * septiembre de 2026 (docs.alibanca.com/bancos) y códigos BCV. Para añadir otro banco, agréguelo aquí.
     */
    'banks' => [
        '0102' => 'Banco de Venezuela',
        '0104' => 'Banco Venezolano de Crédito',
        '0105' => 'Banco Mercantil',
        '0108' => 'BBVA Provincial',
        '0114' => 'Bancaribe',
        '0115' => 'Banco Exterior',
        '0128' => 'Banco Caroní',
        '0134' => 'Banesco',
        '0137' => 'Banco Sofitasa',
        '0138' => 'Banco Plaza',
        '0146' => 'Bangente',
        '0151' => 'Banco Fondo Común (BFC)',
        '0156' => '100% Banco',
        '0157' => 'Delsur Banco Universal',
        '0163' => 'Banco del Tesoro',
        '0168' => 'Bancrecer',
        '0169' => 'R4 Banco Microfinanciero',
        '0171' => 'Banco Activo',
        '0172' => 'Bancamiga',
        '0173' => 'Banco Internacional de Desarrollo',
        '0174' => 'Banplus',
        '0175' => 'Banco Digital de los Trabajadores',
        '0177' => 'Banfanb',
        '0178' => 'N58 Banco Digital',
        '0191' => 'Banco Nacional de Crédito (BNC)',
    ],

    /**
     * Límites de las imágenes del administrador (QR y logo).
     */
    'images' => [
        'folder' => 'uploads/pagomovil',
        'max_kilobytes' => 2048,
        'mimes' => 'jpg,jpeg,png,webp',
    ],

    'store_route' => 'pagomovil.store',
];
