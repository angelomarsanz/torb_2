<?php

namespace Modules\Gateway\Contracts;

/**
 * Contrato de los procesadores de pagos de confirmación manual.
 * Permite que el flujo común valide la solicitud antes de que el procesador guarde archivos.
 */
interface ManualPaymentProcessorInterface
{
    /**
     * Alias del gateway al que pertenece el procesador (nombre del módulo en minúsculas).
     *
     * @return string
     */
    public function gatewayAlias(): string;

    /**
     * Reglas de validación del formulario de pago (comprobante y mensaje).
     *
     * @return array
     */
    public function validationRules(): array;
}
