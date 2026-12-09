<?php

namespace Modules\PagoMovil\Processor;

use Modules\Gateway\Processor\ManualPaymentProcessor;
use Modules\PagoMovil\Response\PagoMovilResponse;

/**
 * Procesador de Pago Móvil. El flujo común (validación del medio, monto en el servidor, comprobantes y
 * respuesta pendiente) está en ManualPaymentProcessor; aquí solo se define la identidad del medio.
 */
class PagoMovilProcessor extends ManualPaymentProcessor
{
    public function gatewayAlias(): string
    {
        return 'pagomovil';
    }

    protected function responseClass(): string
    {
        return PagoMovilResponse::class;
    }

    /**
     * Datos del destinatario que quedan registrados con el pago, leídos de la configuración del servidor.
     * El titular solo se incluye si está configurado.
     *
     * @param object $settings Configuración guardada
     * @return array Lista de ['label' => , 'value' => ]
     */
    protected function recipientSnapshot(object $settings): array
    {
        $banks = config('pagomovil.banks');
        $bankCode = (string) ($settings->bank_code ?? '');
        $bankName = isset($banks[$bankCode]) ? $bankCode . ' - ' . $banks[$bankCode] : $bankCode;

        $rows = [
            ['label' => 'Bank', 'value' => $bankName],
            ['label' => 'Phone number', 'value' => (string) ($settings->phone ?? '')],
            ['label' => 'Identity document', 'value' => (string) ($settings->document ?? '')],
        ];

        if (trim((string) ($settings->holder ?? '')) !== '') {
            $rows[] = ['label' => 'Account holder', 'value' => trim($settings->holder)];
        }

        return $rows;
    }
}
