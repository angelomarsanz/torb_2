<?php

namespace Modules\PagoMovil\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Modules\Addons\Entities\Addon;
use Modules\Gateway\Services\ManualPayments\AmountConverter;
use Modules\PagoMovil\Entities\PagoMovil;

/**
 * Configuración administrativa de Pago Móvil (modal del listado de addons).
 *
 * Las rutas exigen administrador autenticado y el permiso payment_settings. Toda la validación se hace
 * en el servidor; las imágenes (QR y logo) se validan por su contenido y se guardan con nombre aleatorio.
 */
class PagoMovilController extends Controller
{
    /**
     * Devuelve el formulario de configuración para el modal del administrador.
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function edit()
    {
        $gateway = PagoMovil::first();
        $settings = $gateway?->data;
        $addon = Addon::findOrFail('PagoMovil');

        return response()->json([
            'html' => view('pagomovil::partial.form', [
                'gateway' => $gateway,
                'settings' => $settings,
                'addon' => $addon,
                'banks' => config('pagomovil.banks'),
                'currencies' => \App\Models\Currency::getAll()->where('status', 'Active')->values(),
                'defaultName' => config('pagomovil.default_name'),
            ])->render(),
            'status' => true,
        ], 200);
    }

    /**
     * Valida y guarda la configuración de Pago Móvil.
     *
     * @param Request $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public function store(Request $request)
    {
        $images = config('pagomovil.images');
        $converter = new AmountConverter;

        try {
            $validated = $request->validate([
                'name' => ['required', 'string', 'max:100'],
                'phone' => ['required', 'string', 'max:25', 'regex:/^\+?[0-9][0-9\s\-()]{6,24}$/'],
                'document' => ['required', 'string', 'max:20', 'regex:/^[VEJGPvejgp]?[\s\-]?[0-9][0-9.\-]{4,14}$/'],
                'bank_code' => ['required', 'string', Rule::in(array_keys(config('pagomovil.banks')))],
                'holder' => ['nullable', 'string', 'max:100'],
                'currency_id' => ['required', 'integer', function ($attribute, $value, $fail) use ($converter) {
                    if (!$converter->activeCurrency($value)) {
                        $fail(__('The selected currency is not available.'));
                    }
                }],
                'status' => ['required', Rule::in(['0', '1'])],
                'qr_image' => ['nullable', 'file', 'mimes:' . $images['mimes'], 'max:' . $images['max_kilobytes']],
                'logo_image' => ['nullable', 'file', 'mimes:' . $images['mimes'], 'max:' . $images['max_kilobytes']],
                'remove_qr' => ['nullable', 'boolean'],
                'remove_logo' => ['nullable', 'boolean'],
            ]);
        } catch (ValidationException $e) {
            // El formulario vive en un modal: el primer error se muestra en el aviso del listado de addons.
            return back()->withInput()->with(['AddonStatus' => 'fail', 'AddonMessage' => $e->validator->errors()->first()]);
        }

        $previous = PagoMovil::first()?->data;

        $data = [
            'name' => trim($validated['name']),
            'phone' => trim($validated['phone']),
            'document' => trim($validated['document']),
            'bank_code' => $validated['bank_code'],
            'holder' => trim((string) ($validated['holder'] ?? '')),
            'currency_id' => (int) $validated['currency_id'],
            'status' => (string) $validated['status'],
            'qr_image' => $this->resolveImage($request, 'qr_image', 'remove_qr', $previous->qr_image ?? null),
            'logo_image' => $this->resolveImage($request, 'logo_image', 'remove_logo', $previous->logo_image ?? null),
        ];

        PagoMovil::updateOrCreate(
            ['alias' => config('pagomovil.alias')],
            [
                'name' => $data['name'],
                'status' => (int) $data['status'],
                'sandbox' => 1,
                'image' => 'thumbnail.png',
                'data' => json_encode($data),
            ]
        );

        return back()->with(['AddonStatus' => 'success', 'AddonMessage' => __('Pago Móvil settings updated.')]);
    }

    /**
     * Decide el nombre de archivo final de una imagen: la conserva, la reemplaza o la elimina.
     *
     * @param Request $request
     * @param string $field Campo de archivo del formulario
     * @param string $removeField Casilla de eliminación
     * @param string|null $current Nombre de archivo actual
     * @return string|null
     */
    private function resolveImage(Request $request, string $field, string $removeField, ?string $current): ?string
    {
        if ($request->hasFile($field)) {
            $file = $request->file($field);
            $name = Str::random(40) . '.' . $file->guessExtension();
            $file->move(public_path(config('pagomovil.images.folder')), $name);
            $this->deleteImage($current);

            return $name;
        }

        if ($request->boolean($removeField)) {
            $this->deleteImage($current);

            return null;
        }

        return $current;
    }

    /**
     * Elimina una imagen previa de la carpeta de Pago Móvil sin permitir salir de ella.
     *
     * @param string|null $name Nombre de archivo guardado
     * @return void
     */
    private function deleteImage(?string $name): void
    {
        if (!$name || $name !== basename($name)) {
            return;
        }

        $path = public_path(config('pagomovil.images.folder') . '/' . $name);
        if (File::isFile($path)) {
            File::delete($path);
        }
    }
}
