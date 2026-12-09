<?php

namespace Modules\Gateway\Response;

use Modules\Gateway\Contracts\HasDataResponseInterface;
use Modules\Gateway\Entities\Gateway;

/**
 * Base de las respuestas de los pagos de confirmación manual.
 *
 * Cada addon define su propia subclase (alias y nombre del gateway). La respuesta siempre queda
 * en estado `pending`: ningún pago manual se confirma sin la aprobación de un administrador.
 */
abstract class ManualPaymentResponse extends Response implements HasDataResponseInterface
{
    public $attachments;
    public $note;
    public $payment_method;
    protected array $payload;

    /**
     * Alias del gateway al que pertenece la respuesta.
     *
     * @return string
     */
    abstract protected function gatewayAlias(): string;

    /**
     * @param array $payload Datos del pago calculados por el procesador (incluye `receipts`)
     * @param string|null $note Mensaje al anfitrión
     */
    public function __construct(array $payload, ?string $note)
    {
        $this->payload = $payload;
        $this->attachments = json_encode(array_column($payload['receipts'] ?? [], 'name'));
        $this->note = $note;
        $this->payment_method = Gateway::where('alias', $this->gatewayAlias())->first();
        $this->setPaymentStatus('pending');
    }

    /**
     * Datos de trazabilidad del pago (monto esperado, divisa, tasa, destinatario y comprobantes).
     *
     * @return array
     */
    public function payload(): array
    {
        return $this->payload;
    }

    public function getRawResponse(): string
    {
        return json_encode($this->payload);
    }

    public function getResponse(): string
    {
        return json_encode([
            'amount' => $this->payload['expected_amount'] ?? null,
            'amount_captured' => 0,
            'currency' => $this->payload['currency_code'] ?? null,
        ]);
    }

    protected function setPaymentStatus($status)
    {
        $this->status = $status;
    }
}
