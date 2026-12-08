<?php

/*
|--------------------------------------------------------------------------
| Rutas administrativas de Pago Móvil
|--------------------------------------------------------------------------
|
| Solo para administradores autenticados con el permiso payment_settings
| (el mismo que protege Ajustes > Métodos de pago).
|
*/

Route::prefix('admin/pagomovil')
    ->as('pagomovil.')
    ->middleware(['guest:admin', 'permission:payment_settings'])
    ->namespace('Modules\PagoMovil\Http\Controllers')
    ->group(function () {
        Route::get('/edit', 'PagoMovilController@edit')->name('edit');
        Route::post('/store', 'PagoMovilController@store')->name('store');
    });
