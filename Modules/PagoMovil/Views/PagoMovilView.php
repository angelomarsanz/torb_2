<?php

namespace Modules\PagoMovil\Views;

use Modules\Gateway\Views\ManualPaymentView;

/**
 * Vista de pago de Pago Móvil. Los datos del destinatario se leen siempre de la configuración
 * guardada en el servidor; el cliente no puede modificarlos.
 */
class PagoMovilView extends ManualPaymentView
{
    protected static function gatewayAlias(): string
    {
        return 'pagomovil';
    }

    protected static function viewName(): string
    {
        return 'pagomovil::pay';
    }

    /**
     * Banco, QR y logo listos para la plantilla (sin imágenes rotas si faltan).
     *
     * @param object $settings Configuración guardada
     * @return array
     */
    protected static function extraViewData(object $settings): array
    {
        $banks = config('pagomovil.banks');
        $bankCode = (string) ($settings->bank_code ?? '');
        $folder = config('pagomovil.images.folder');

        return [
            'bankName' => $banks[$bankCode] ?? $bankCode,
            'bankCode' => $bankCode,
            'qrUrl' => static::imageUrl($folder, $settings->qr_image ?? null),
            'logoUrl' => static::imageUrl($folder, $settings->logo_image ?? null),
        ];
    }

    /**
     * URL pública de una imagen si el archivo existe; null en caso contrario.
     *
     * @param string $folder Carpeta relativa a public/
     * @param string|null $name Nombre de archivo guardado
     * @return string|null
     */
    private static function imageUrl(string $folder, ?string $name): ?string
    {
        if (!$name || $name !== basename($name) || !is_file(public_path($folder . '/' . $name))) {
            return null;
        }

        return url('public/' . $folder . '/' . $name);
    }
}
