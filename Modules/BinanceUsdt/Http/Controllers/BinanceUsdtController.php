<?php

namespace Modules\BinanceUsdt\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Modules\Addons\Entities\Addon;
use Modules\BinanceUsdt\Entities\BinanceUsdt;
use Modules\Gateway\Services\ManualPayments\AdminImageStorage;
use Modules\Gateway\Services\ManualPayments\AmountConverter;

/**
 * Configuración administrativa de Binance - USDT (modal del listado de addons).
 *
 * Las rutas exigen administrador autenticado y el permiso payment_settings. Toda la validación se hace
 * en el servidor. El QR se valida por su contenido y se guarda con nombre aleatorio. El enlace de pago
 * solo admite https para que el botón del cliente no pueda apuntar a esquemas peligrosos (javascript:, data:).
 */
class BinanceUsdtController extends Controller
{
    /**
     * Devuelve el formulario de configuración para el modal del administrador.
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function edit()
    {
        $gateway = BinanceUsdt::first();
        $settings = $gateway?->data;
        $addon = Addon::findOrFail('BinanceUsdt');
        $currency = (new AmountConverter)->activeCurrencyByCode(config('binanceusdt.currency_code'));

        return response()->json([
            'html' => view('binanceusdt::partial.form', [
                'gateway' => $gateway,
                'settings' => $settings,
                'addon' => $addon,
                'defaultName' => config('binanceusdt.default_name'),
                'currencyCode' => config('binanceusdt.currency_code'),
                'currencyAvailable' => $currency !== null,
                'qrUrl' => (new AdminImageStorage(config('binanceusdt.images.folder')))->url($settings->qr_image ?? null),
            ])->render(),
            'status' => true,
        ], 200);
    }

    /**
     * Valida y guarda la configuración de Binance - USDT.
     *
     * @param Request $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public function store(Request $request)
    {
        $images = config('binanceusdt.images');
        $storage = new AdminImageStorage($images['folder']);

        try {
            $validated = $request->validate([
                'name' => ['required', 'string', 'max:100'],
                'email' => ['required', 'string', 'email', 'max:191'],
                'binance_id' => ['required', 'string', 'max:50', 'regex:/^[A-Za-z0-9_\-]{3,50}$/'],
                'pay_link' => ['required', 'string', 'max:500', 'url', 'regex:/^https:\/\/\S+$/i'],
                'status' => ['required', Rule::in(['0', '1'])],
                'qr_image' => ['nullable', 'file', 'mimes:' . $images['mimes'], 'max:' . $images['max_kilobytes']],
                'remove_qr' => ['nullable', 'boolean'],
            ]);
        } catch (ValidationException $e) {
            // El formulario vive en un modal: el primer error se muestra en el aviso del listado de addons.
            return back()->withInput()->with(['AddonStatus' => 'fail', 'AddonMessage' => $e->validator->errors()->first()]);
        }

        $previous = BinanceUsdt::first()?->data;

        $data = [
            'name' => trim($validated['name']),
            'email' => trim($validated['email']),
            'binance_id' => trim($validated['binance_id']),
            'pay_link' => trim($validated['pay_link']),
            'status' => (string) $validated['status'],
            'qr_image' => $storage->resolve($request, 'qr_image', 'remove_qr', $previous->qr_image ?? null),
        ];

        BinanceUsdt::updateOrCreate(
            ['alias' => config('binanceusdt.alias')],
            [
                'name' => $data['name'],
                'status' => (int) $data['status'],
                'sandbox' => 1,
                'image' => 'thumbnail.png',
                'data' => json_encode($data),
            ]
        );

        return back()->with(['AddonStatus' => 'success', 'AddonMessage' => __('Binance - USDT settings updated.')]);
    }
}
