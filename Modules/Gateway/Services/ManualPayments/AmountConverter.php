<?php

namespace Modules\Gateway\Services\ManualPayments;

use App\Http\Helpers\Common;
use App\Models\Currency;

/**
 * Convierte montos entre las divisas configuradas en Ajustes > Divisas.
 *
 * Reutiliza Common::convert_currency (mismo mecanismo y redondeo que el resto del sistema):
 * no hay tasas propias, tasas externas ni servicios de conversión. Recibe datos puros
 * (monto y códigos de divisa) para poder usarse con reservas, planes u otros cobros.
 */
class AmountConverter
{
    /**
     * Devuelve una divisa activa por su id, o null si ya no existe o está inactiva.
     *
     * @param int|string|null $currencyId Id de la tabla `currency`
     * @return Currency|null
     */
    public function activeCurrency($currencyId): ?Currency
    {
        if ($currencyId === null || $currencyId === '' || !is_numeric($currencyId)) {
            return null;
        }

        $currency = Currency::getAll()->firstWhere('id', (int) $currencyId);

        return ($currency && $currency->status === 'Active') ? $currency : null;
    }

    /**
     * Devuelve una divisa activa por su código (por ejemplo 'USD'), o null si no existe o está inactiva.
     * Se usa en medios de pago cuya divisa es fija y no la elige el administrador.
     *
     * @param string|null $code Código de la tabla `currency`
     * @return Currency|null
     */
    public function activeCurrencyByCode(?string $code): ?Currency
    {
        if ($code === null || trim($code) === '') {
            return null;
        }

        $currency = Currency::getAll()->firstWhere('code', strtoupper(trim($code)));

        return ($currency && $currency->status === 'Active') ? $currency : null;
    }

    /**
     * Divisa por defecto del sistema (en la que se guardan los totales de las reservas).
     *
     * @return Currency
     */
    public function defaultCurrency(): Currency
    {
        return Currency::getAll()->firstWhere('default', 1);
    }

    /**
     * Convierte un monto entre dos divisas con las tasas vigentes.
     *
     * @param float $amount Monto original
     * @param string $fromCode Código de la divisa de origen
     * @param string $toCode Código de la divisa de destino
     * @return float
     */
    public function convert(float $amount, string $fromCode, string $toCode): float
    {
        if ($fromCode === $toCode) {
            return $amount;
        }

        return (float) Common::convert_currency($fromCode, $toCode, $amount);
    }

    /**
     * Convierte pasando por la divisa por defecto, como lo hace el sistema al guardar una reserva
     * (el total de la reserva queda en la divisa por defecto). Si el origen ya es el destino, no convierte.
     *
     * @param float $amount Monto en la divisa de origen
     * @param string $sourceCode Código de la divisa de origen
     * @param string $targetCode Código de la divisa del medio de pago
     * @return float
     */
    public function convertViaDefault(float $amount, string $sourceCode, string $targetCode): float
    {
        if ($sourceCode === $targetCode) {
            return $amount;
        }

        $defaultCode = $this->defaultCurrency()->code;
        $inDefault = $this->convert($amount, $sourceCode, $defaultCode);

        return $this->convert($inDefault, $defaultCode, $targetCode);
    }

    /**
     * Da formato numérico (miles con punto, decimales con coma) y coloca el símbolo según las preferencias.
     * Usa 0 decimales si la tasa supera 1000, igual que el redondeo del sistema.
     *
     * @param float $amount Monto a mostrar
     * @param Currency $currency Divisa del monto
     * @return string
     */
    public function format(float $amount, Currency $currency): string
    {
        $decimals = $currency->rate > 1000 ? 0 : 2;

        return moneyFormat($currency->symbol, number_format($amount, $decimals, ',', '.'));
    }
}
