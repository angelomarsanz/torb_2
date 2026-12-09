<?php

namespace Modules\Gateway\Contracts;

/**
 * Describe qué se está cobrando con un pago manual, sin depender de reservas ni de planes.
 * Hoy lo implementa BookingPaymentContext (reservas); el checkout de planes de negocios
 * podrá aportar su propia implementación sin modificar Gateway.
 */
interface ManualPaymentContext
{
    /**
     * Monto total a cobrar, expresado en la divisa que devuelve sourceCurrencyCode().
     *
     * @return float
     */
    public function amount(): float;

    /**
     * Código de la divisa en la que está expresado el monto original.
     *
     * @return string
     */
    public function sourceCurrencyCode(): string;

    /**
     * Convierte el monto a la divisa de destino con la tasa configurada en Ajustes > Divisas.
     * El contexto decide la ruta de conversión para coincidir con lo que registra el sistema.
     *
     * @param string $targetCurrencyCode Código de la divisa del medio de pago
     * @return float
     */
    public function amountIn(string $targetCurrencyCode): float;
}
