{{-- Formulario de configuración de Pago Móvil (se carga en el modal del listado de addons). --}}
@php
    $currentName = old('name', $gateway->name ?? $defaultName);
    $currentStatus = (string) old('status', $gateway->status ?? 1);
    $folder = config('pagomovil.images.folder');
    $imageUrl = function ($name) use ($folder) {
        return ($name && is_file(public_path($folder . '/' . $name))) ? url('public/' . $folder . '/' . $name) : null;
    };
    $qrUrl = $imageUrl($settings->qr_image ?? null);
    $logoUrl = $imageUrl($settings->logo_image ?? null);
    $currentCurrency = (string) old('currency_id', $settings->currency_id ?? '');
    $currencyMissing = $currentCurrency !== '' && !$currencies->contains('id', (int) $currentCurrency);
@endphp

<form action="{{ route(config('pagomovil.store_route')) }}" method="post" enctype="multipart/form-data" id="form-pago-movil">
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
            <label class="addon-modal-label">{{ __('Phone number') }} <span class="addon-modal-danger">*</span></label>
            <div class="addon-modal-field">
                <input type="text" class="addon-modal-input" name="phone" maxlength="25" required inputmode="tel"
                    placeholder="0414-1234567" value="{{ old('phone', $settings->phone ?? '') }}">
            </div>
        </div>

        <div class="addon-modal-form-row">
            <label class="addon-modal-label">{{ __('Identity document') }} <span class="addon-modal-danger">*</span></label>
            <div class="addon-modal-field">
                <input type="text" class="addon-modal-input" name="document" maxlength="20" required
                    placeholder="V-12345678" value="{{ old('document', $settings->document ?? '') }}">
            </div>
        </div>

        <div class="addon-modal-form-row">
            <label class="addon-modal-label">{{ __('Bank') }} <span class="addon-modal-danger">*</span></label>
            <div class="addon-modal-field">
                <select class="addon-modal-input" name="bank_code" required>
                    <option value="">{{ __('Select a bank') }}</option>
                    @foreach ($banks as $code => $bankName)
                        <option value="{{ $code }}" {{ (string) old('bank_code', $settings->bank_code ?? '') === (string) $code ? 'selected' : '' }}>
                            {{ $code }} - {{ $bankName }}
                        </option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="addon-modal-form-row">
            <label class="addon-modal-label">{{ __('Account holder') }}</label>
            <div class="addon-modal-field">
                <input type="text" class="addon-modal-input" name="holder" maxlength="100" value="{{ old('holder', $settings->holder ?? '') }}">
                <div class="mt-1 text-muted" style="font-size: 0.775rem;">{{ __('Optional. It is only shown to the guest when it has a value.') }}</div>
            </div>
        </div>

        <div class="addon-modal-form-row">
            <label class="addon-modal-label">{{ __('Payment method currency') }} <span class="addon-modal-danger">*</span></label>
            <div class="addon-modal-field">
                <select class="addon-modal-input" name="currency_id" required>
                    <option value="">{{ __('Select a currency') }}</option>
                    @foreach ($currencies as $currency)
                        <option value="{{ $currency->id }}" {{ $currentCurrency === (string) $currency->id ? 'selected' : '' }}>
                            {{ $currency->name }} ({{ $currency->code }}) - {{ __('Rate') }}: {{ $currency->rate }}
                        </option>
                    @endforeach
                </select>
                @if ($currencyMissing)
                    <div class="mt-1 text-danger" style="font-size: 0.775rem;">{{ __('The previously selected currency is no longer available. Select another one.') }}</div>
                @endif
                <div class="mt-1 text-muted" style="font-size: 0.775rem;">
                    {{ __('Select the Venezuelan bolívar. The amount is converted with the rate configured in Settings > Currencies.') }}
                </div>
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
                <div class="mt-1 text-muted" style="font-size: 0.775rem;">{{ __('JPG, PNG or WEBP. Maximum 2 MB.') }}</div>
            </div>
        </div>

        <div class="addon-modal-form-row">
            <label class="addon-modal-label">{{ __('Bank or payment method logo') }}</label>
            <div class="addon-modal-field reda-pm-archivo">
                <img src="{{ $logoUrl ?? '' }}" alt="{{ __('Preview') }}" class="reda-pm-archivo__vista" data-original="{{ $logoUrl ?? '' }}" style="{{ $logoUrl ? '' : 'display:none;' }}">
                <input type="file" name="logo_image" class="addon-modal-input" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">
                @if ($logoUrl)
                    <label class="reda-pm-archivo__quitar"><input type="checkbox" name="remove_logo" value="1"> {{ __('Remove current image') }}</label>
                @endif
                <div class="mt-1 text-muted" style="font-size: 0.775rem;">{{ __('JPG, PNG or WEBP. Maximum 2 MB.') }}</div>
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
