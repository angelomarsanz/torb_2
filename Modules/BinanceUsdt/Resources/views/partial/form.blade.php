{{-- Formulario de configuración de Binance - USDT (se carga en el modal del listado de addons). --}}
@php
    $currentName = old('name', $gateway->name ?? $defaultName);
    $currentStatus = (string) old('status', $gateway->status ?? 1);
@endphp

<form action="{{ route(config('binanceusdt.store_route')) }}" method="post" enctype="multipart/form-data" id="form-binance-usdt">
    @csrf
    <div class="addon-modal-body">

        <div class="addon-modal-form-row">
            <label class="addon-modal-label">{{ __('Display Name') }} <span class="addon-modal-danger">*</span></label>
            <div class="addon-modal-field">
                <input type="text" class="addon-modal-input" name="name" maxlength="100" required value="{{ $currentName }}">
                <div class="mt-1 text-muted" style="font-size: 0.775rem;">{{ __('This is the name the guest will see at checkout.') }}</div>
            </div>
        </div>

        <div class="addon-modal-form-row">
            <label class="addon-modal-label">{{ __('Binance email') }} <span class="addon-modal-danger">*</span></label>
            <div class="addon-modal-field">
                <input type="email" class="addon-modal-input" name="email" maxlength="191" required inputmode="email"
                    value="{{ old('email', $settings->email ?? '') }}">
            </div>
        </div>

        <div class="addon-modal-form-row">
            <label class="addon-modal-label">{{ __('Binance ID') }} <span class="addon-modal-danger">*</span></label>
            <div class="addon-modal-field">
                <input type="text" class="addon-modal-input" name="binance_id" maxlength="50" required
                    value="{{ old('binance_id', $settings->binance_id ?? '') }}">
            </div>
        </div>

        <div class="addon-modal-form-row">
            <label class="addon-modal-label">{{ __('Payment link') }} <span class="addon-modal-danger">*</span></label>
            <div class="addon-modal-field">
                <input type="url" class="addon-modal-input" name="pay_link" maxlength="500" required
                    placeholder="https://..." value="{{ old('pay_link', $settings->pay_link ?? '') }}">
                <div class="mt-1 text-muted" style="font-size: 0.775rem;">{{ __('It must start with https://. The guest sees it as the "Pay on Binance" button.') }}</div>
            </div>
        </div>

        <div class="addon-modal-form-row">
            <label class="addon-modal-label">{{ __('QR code') }}</label>
            <div class="addon-modal-field reda-pm-archivo">
                <img src="{{ $qrUrl ?? '' }}" alt="{{ __('Preview') }}" class="reda-pm-archivo__vista" data-original="{{ $qrUrl ?? '' }}" style="{{ $qrUrl ? '' : 'display:none;' }}">
                <input type="file" name="qr_image" class="addon-modal-input" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">
                @if ($qrUrl)
                    <label class="reda-pm-archivo__quitar"><input type="checkbox" name="remove_qr" value="1"> {{ __('Remove current image') }}</label>
                @endif
                <div class="mt-1 text-muted" style="font-size: 0.775rem;">{{ __('Optional. JPG, PNG or WEBP. Maximum 2 MB. If there is no image, the QR block is not shown.') }}</div>
            </div>
        </div>

        <div class="addon-modal-form-row">
            <label class="addon-modal-label">{{ __('Payment method currency') }}</label>
            <div class="addon-modal-field">
                <div class="fw-semibold">{{ $currencyCode }}</div>
                @unless ($currencyAvailable)
                    <div class="mt-1 text-danger" style="font-size: 0.775rem;">{{ __('The :code currency is not active in Settings > Currencies. The payment method will not work until it is.', ['code' => $currencyCode]) }}</div>
                @endunless
                <div class="mt-1 text-muted" style="font-size: 0.775rem;">{{ __('This payment method is always charged in USD, using the rate configured in Settings > Currencies.') }}</div>
            </div>
        </div>

        <div class="addon-modal-form-row">
            <label class="addon-modal-label">{{ __('Status') }} <span class="addon-modal-danger">*</span></label>
            <div class="addon-modal-field">
                <select class="addon-modal-input" name="status" required>
                    <option value="1" {{ $currentStatus === '1' ? 'selected' : '' }}>{{ __('Active') }}</option>
                    <option value="0" {{ $currentStatus === '0' ? 'selected' : '' }}>{{ __('Inactive') }}</option>
                </select>
            </div>
        </div>
    </div>
    <div class="addon-modal-foot">
        <button type="button" class="addon-modal-cancel">{{ __('Cancel') }}</button>
        <button type="submit" class="addon-modal-submit">{{ __('Save Changes') }}</button>
    </div>
</form>
