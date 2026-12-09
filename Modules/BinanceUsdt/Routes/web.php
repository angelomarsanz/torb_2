<?php

/*
|--------------------------------------------------------------------------
| Rutas administrativas de Binance - USDT
|--------------------------------------------------------------------------
|
| Solo para administradores autenticados con el permiso payment_settings
| (el mismo que protege Ajustes > Métodos de pago).
|
*/

Route::prefix('admin/binanceusdt')
    ->as('binanceusdt.')
    ->middleware(['guest:admin', 'permission:payment_settings'])
    ->namespace('Modules\BinanceUsdt\Http\Controllers')
    ->group(function () {
        Route::get('/edit', 'BinanceUsdtController@edit')->name('edit');
        Route::post('/store', 'BinanceUsdtController@store')->name('store');
    });
