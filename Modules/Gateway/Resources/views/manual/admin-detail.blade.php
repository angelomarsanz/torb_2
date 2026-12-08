{{--
    Detalle administrativo genérico de un pago de confirmación manual (se incluye desde
    resources/views/admin/bookings/detail.blade.php cuando el addon no define su propio parcial
    `{alias}::admin.detalle-reserva`). Requiere $result (reserva).
--}}
@php
    $manualPayment = \Modules\Gateway\Entities\ManualPayment::where('payable_type', $result->getMorphClass())
        ->where('payable_id', $result->id)->latest('id')->first();
    $receiptUrls = is_array($result->attachment) ? $result->attachment : [];
    $receiptsMeta = $manualPayment->receipts ?? [];
    $payCurrency = $manualPayment
        ? \App\Models\Currency::getAll()->firstWhere('code', $manualPayment->currency_code)
        : null;
    $statusLabels = [
        'pending' => __('Pending confirmation'),
        'approved' => __('Approved'),
        'rejected' => __('Rejected'),
    ];
@endphp

<div class="settings-field-row">
    <label class="settings-field-label">{{ __('Manual payment') }}</label>
    <div class="settings-field-input pt-2">
        <div class="f-13 text-muted">
            <div><strong>{{ __('Payment Method') }}:</strong> {{ $manualPayment->gateway_name ?? $result->payment_methods?->name }}</div>
            @if ($manualPayment)
                <div>
                    <strong>{{ __('Status') }}:</strong>
                    {{ $statusLabels[$manualPayment->status] ?? $manualPayment->status }}
                </div>
                <div>
                    <strong>{{ __('Expected amount') }}:</strong>
                    @if ($payCurrency)
                        {{ (new \Modules\Gateway\Services\ManualPayments\AmountConverter)->format((float) $manualPayment->expected_amount, $payCurrency) }}
                    @else
                        {{ number_format((float) $manualPayment->expected_amount, 2, ',', '.') }} {{ $manualPayment->currency_code }}
                    @endif
                </div>
                <div>
                    <strong>{{ __('Reservation amount') }}:</strong>
                    {{ number_format((float) $manualPayment->base_amount, 2, ',', '.') }} {{ $manualPayment->base_currency_code }}
                </div>
                <div><strong>{{ __('Exchange rate used') }}:</strong> {{ rtrim(rtrim(number_format((float) $manualPayment->rate_used, 6, ',', '.'), '0'), ',') }}</div>
            @endif
        </div>
    </div>
</div>

@if ($manualPayment && !empty($manualPayment->recipient_snapshot))
    <div class="settings-field-row">
        <label class="settings-field-label">{{ __('Recipient data shown to the guest') }}</label>
        <div class="settings-field-input pt-2">
            <div class="f-13 text-muted">
                @foreach ($manualPayment->recipient_snapshot as $row)
                    <div><strong>{{ __($row['label'] ?? '') }}:</strong> {{ $row['value'] ?? '' }}</div>
                @endforeach
            </div>
        </div>
    </div>
@endif

@if (count($receiptUrls) > 0)
    <div class="settings-field-row">
        <label class="settings-field-label">{{ __('Payment receipts') }}</label>
        <div class="settings-field-input pt-2">
            <div class="d-flex flex-wrap gap-2">
                @foreach ($receiptUrls as $i => $url)
                    @php $isPdf = ($receiptsMeta[$i]['mime'] ?? '') === 'application/pdf'; @endphp
                    <a href="{{ $url }}" target="_blank" rel="noopener" class="reda-pm-admin-comprobante {{ $isPdf ? 'es-pdf' : '' }}">
                        @if ($isPdf)
                            <i class="fa fa-file-pdf-o"></i> {{ __('Receipt') }} {{ $i + 1 }} (PDF)
                        @else
                            <img src="{{ $url }}" alt="{{ __('Receipt') }} {{ $i + 1 }}" class="rounded border shadow-sm" style="width: 80px; height: 60px; object-fit: cover;">
                        @endif
                    </a>
                @endforeach
            </div>
        </div>
    </div>
@endif
