<?php

namespace Modules\PagoMovil\Response;

use Modules\Gateway\Response\ManualPaymentResponse;

/**
 * Respuesta de Pago Móvil: siempre pendiente de confirmación administrativa.
 */
class PagoMovilResponse extends ManualPaymentResponse
{
    protected function gatewayAlias(): string
    {
        return 'pagomovil';
    }

    public function getGateway(): string
    {
        return 'PagoMovil';
    }
}
