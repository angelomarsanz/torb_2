{{--
    Plantilla común de las pantallas de pago de confirmación manual (Pago Móvil, Binance USDT, etc.).
    Cada addon la extiende y rellena la sección `manual_recipient` con los datos de su destinatario.
    Conserva los nombres #payment-form, attachment[], note y #payment-form-submit que usa la validación
    del plugin REDA (pagos.js).
--}}
@extends('template')
@section('main')
    <div class="container-fluid container-fluid-90 margin-top-85 min-height reda-pago-manual">
        <div class="row">
            <div class="col-md-8 col-sm-8 col-xs-12 mb-5 main-panel p-5 border rounded">
                <div class="pb-3 m-0 text-24 font-weight-700">{{ $title }}</div>

                @if ($errors->has('error'))
                    <div class="alert alert-danger" role="alert">{{ $errors->first('error') }}</div>
                @endif

                <form action="{{ route('gateway.complete', ['gateway' => $gateway->alias]) }}" method="post" id="payment-form" enctype="multipart/form-data">
                    @csrf

                    @yield('manual_recipient')

                    @include('gateway::manual.partials.amount-card')

                    @include('gateway::manual.partials.receipt-fields')

                    <div class="col-sm-12 p-0 text-right mt-4">
                        <button id="payment-form-submit" type="submit" class="btn vbtn-outline-success text-16 font-weight-700 px-5 pt-3 pb-3">
                            {{ __('Confirm') }}
                        </button>
                    </div>
                </form>
            </div>

            <div class="col-md-4 mb-5">
                @include('gateway::manual.partials.booking-summary')
            </div>
        </div>
    </div>
@stop
