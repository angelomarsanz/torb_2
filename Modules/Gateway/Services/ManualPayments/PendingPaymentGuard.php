<?php

namespace Modules\Gateway\Services\ManualPayments;

use App\Models\Bookings;

/**
 * Evita comprobantes duplicados: determina si una reserva ya tiene un pago manual
 * pendiente de confirmación administrativa.
 */
class PendingPaymentGuard
{
    /**
     * Una reserva tiene pago manual pendiente cuando su medio de pago es de confirmación manual,
     * sigue en Pending/Processing y existe un registro pendiente o, en reservas anteriores a
     * manual_payments, un comprobante adjunto.
     *
     * @param Bookings $booking Reserva a comprobar
     * @return bool
     */
    public function hasPending(Bookings $booking): bool
    {
        if (!is_numeric($booking->payment_method_id) || (int) $booking->payment_method_id <= 0) {
            return false;
        }

        if (!in_array($booking->status, ['Pending', 'Processing'], true)) {
            return false;
        }

        $gateway = $booking->payment_methods;
        if (!$gateway || !isOfflineGateway($gateway->alias)) {
            return false;
        }

        if ((new PaymentRecorder)->hasPending($booking)) {
            return true;
        }

        return trim((string) $booking->getRawOriginal('attachment')) !== '';
    }
}
