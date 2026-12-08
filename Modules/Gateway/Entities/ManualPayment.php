<?php

namespace Modules\Gateway\Entities;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * Registro de trazabilidad de un pago de confirmación manual.
 *
 * Guarda, al momento de pagar, el monto esperado en la divisa del medio de pago, la tasa usada,
 * una copia de los datos del destinatario y los metadatos de los comprobantes. El pagable es
 * polimórfico: hoy una reserva (App\Models\Bookings) y, en el futuro, otros cobros como los planes.
 */
class ManualPayment extends Model
{
    public const STATUS_PENDING = 'pending';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_REJECTED = 'rejected';

    protected $table = 'manual_payments';

    protected $fillable = [
        'payable_type', 'payable_id', 'gateway_alias', 'gateway_id', 'gateway_name',
        'base_amount', 'base_currency_code', 'currency_id', 'currency_code', 'rate_used',
        'expected_amount', 'recipient_snapshot', 'receipts', 'status',
    ];

    protected $casts = [
        'recipient_snapshot' => 'array',
        'receipts' => 'array',
    ];

    /**
     * Elemento cobrado (reserva, plan, etc.).
     *
     * @return MorphTo
     */
    public function payable(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * Pagos pendientes de confirmación administrativa.
     *
     * @param Builder $query
     * @return Builder
     */
    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_PENDING);
    }
}
