<?php

namespace Modules\Gateway\Services\ManualPayments;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Modules\Gateway\Entities\ManualPayment;

/**
 * Registra y actualiza la trazabilidad de los pagos manuales en la tabla manual_payments.
 * Es independiente del tipo de cobro: recibe cualquier modelo como "pagable".
 */
class PaymentRecorder
{
    private static ?bool $tableExists = null;

    /**
     * Olvida el resultado en caché de la existencia de la tabla (útil en pruebas).
     *
     * @return void
     */
    public static function flushTableCache(): void
    {
        self::$tableExists = null;
    }

    /**
     * Indica si la migración de manual_payments ya se ejecutó. Así los pagos existentes (por ejemplo
     * DirectBankTransfer) no se interrumpen si el sistema se actualiza antes de migrar.
     *
     * @return bool
     */
    private function tableExists(): bool
    {
        return self::$tableExists ??= Schema::hasTable('manual_payments');
    }

    /**
     * Crea un registro pendiente de confirmación para el elemento cobrado.
     *
     * @param Model $payable Reserva, plan u otro elemento cobrado
     * @param array $payload Datos del pago (alias, montos, divisa, tasa, destinatario, comprobantes)
     * @return ManualPayment|null Null si la tabla aún no existe (se registra una advertencia)
     */
    public function record(Model $payable, array $payload): ?ManualPayment
    {
        if (!$this->tableExists()) {
            Log::warning('manual_payments no existe: ejecute las migraciones del módulo Gateway.');
            return null;
        }

        $data = Arr::only($payload, (new ManualPayment)->getFillable());

        return ManualPayment::create(array_merge($data, [
            'payable_type' => $payable->getMorphClass(),
            'payable_id' => $payable->getKey(),
            'status' => ManualPayment::STATUS_PENDING,
        ]));
    }

    /**
     * Marca como aprobados o rechazados los pagos pendientes del elemento.
     *
     * @param Model $payable Elemento cobrado
     * @param string $status ManualPayment::STATUS_APPROVED o ManualPayment::STATUS_REJECTED
     * @return int Cantidad de registros actualizados
     */
    public function markStatus(Model $payable, string $status): int
    {
        if (!$this->tableExists()) {
            return 0;
        }

        return ManualPayment::pending()
            ->where('payable_type', $payable->getMorphClass())
            ->where('payable_id', $payable->getKey())
            ->update(['status' => $status]);
    }

    /**
     * Indica si el elemento ya tiene un pago pendiente de confirmación.
     *
     * @param Model $payable Elemento cobrado
     * @return bool
     */
    public function hasPending(Model $payable): bool
    {
        if (!$this->tableExists()) {
            return false;
        }

        return ManualPayment::pending()
            ->where('payable_type', $payable->getMorphClass())
            ->where('payable_id', $payable->getKey())
            ->exists();
    }
}
