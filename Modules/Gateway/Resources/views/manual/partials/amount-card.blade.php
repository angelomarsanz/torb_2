{{-- Tarjeta destacada con el monto a pagar en la divisa del medio de pago (calculado en el servidor). --}}
<div class="reda-pm-monto" role="status">
    <div class="reda-pm-monto__etiqueta">{{ __('Amount to pay in :currency', ['currency' => $payCurrency->name]) }}</div>
    <div class="reda-pm-monto__valor">{{ $amountToPay }}</div>
    <div class="reda-pm-monto__codigo">{{ $payCurrency->code }}</div>
    <div class="reda-pm-monto__nota">{{ __('Pay exactly this amount so the administrator can confirm your payment.') }}</div>
</div>
