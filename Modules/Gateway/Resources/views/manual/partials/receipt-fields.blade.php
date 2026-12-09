{{-- Campos comunes de comprobante y mensaje al anfitrión de los pagos manuales. --}}
<div class="reda-pm-comprobante">
    <div class="reda-pm-comprobante__campo">
        <label for="attachment" class="reda-pm-comprobante__titulo">
            {{ __('Attach payment document/image') }}<span class="danger-text">*</span>
        </label>
        <input class="form-control" id="attachment" required name="attachment[]" type="file" multiple="multiple"
            accept=".jpg,.jpeg,.png,.webp,.pdf,image/jpeg,image/png,image/webp,application/pdf">
        <small class="form-text text-muted">{{ __('Allowed formats: JPG, PNG, WEBP or PDF. Up to 3 files, maximum 5 MB each.') }}</small>
        <span class="text-danger">{{ $errors->first('attachment') ?: $errors->first('attachment.0') }}</span>
    </div>

    <div class="reda-pm-comprobante__campo">
        <label for="note" class="reda-pm-comprobante__titulo">
            {{ __('Type message to Host.') }}<span class="danger-text">*</span>
        </label>
        <textarea class="form-control" id="note" required name="note" type="text">{{ old('note') }}</textarea>
        <span class="text-danger">{{ $errors->first('note') }}</span>
    </div>
</div>
