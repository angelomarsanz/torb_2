{{-- Archivo maestro para inyectar recursos en el <head> del Usuario --}}
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
<link rel="stylesheet" href="{{ asset('public/css/reda/reda-general-main.min.css') }}?v={{ time() }}">
@if (\Reda\RedaAlojamiento\Http\Controllers\General\RedaPaymentController::pagosDemostracionHabilitados()
    && session('payment_method') === 'directbanktransfer'
    && in_array(session('reda_metodo_pago_demo'), ['transferencia', 'pago_movil'], true))
    <style>#payment-form .banks { display: none; }</style>
@endif
