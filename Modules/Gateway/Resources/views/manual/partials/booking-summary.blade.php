{{-- Resumen de la reserva (columna derecha), igual al de DirectBankTransfer. Requiere $data (PaymentController::getDataForBooking). --}}
<div class="card p-3">
    <a href="{{ url('properties/' . $data->result->slug) }}">
        <img class="card-img-top p-2 rounded" src="{{ $data->result->cover_photo }}" alt="{{ $data->result->name }}" height="180px">
    </a>
    <div class="card-body p-2">
        <a href="{{ url('properties/' . $data->result->slug) }}">
            <p class="text-16 font-weight-700 mb-0">{{ $data->result->name }}</p>
        </a>

        <p class="text-14 mt-2 text-muted mb-0">
            <i class="fas fa-map-marker-alt"></i>
            {{ $data->result?->property_address?->address_line_1 }}, {{ $data->result?->property_address?->state }}, {{ $data->result?->property_address?->country_name }}
        </p>
        <div class="border p-4 mt-4 text-center">
            <p class="text-16 mb-0">
                <strong class="font-weight-700 secondary-text-color">{{ $data->result->property_type_name }}</strong>
                {{ __('for') }}
                <strong class="font-weight-700 secondary-text-color">{{ $data->number_of_guests }} {{ __('Guest') }}</strong>
            </p>
            <div class="text-14"><strong>{{ date(setDateForFront(), strtotime($data->checkin)) }}</strong> to
                <strong>{{ date(setDateForFront(), strtotime($data->checkout)) }}</strong></div>
        </div>

        <div class="border p-4 mt-3">
            @foreach ($data->price_list->date_with_price as $date_price)
                <div class="d-flex justify-content-between text-16">
                    <div><p class="px-4">{{ $date_price->date }}</p></div>
                    <div><p class="px-4">{!! $date_price->price !!}</p></div>
                </div>
            @endforeach
            <hr>
            <div class="d-flex justify-content-between text-16">
                <div><p class="px-4">{{ __('Nights') }}</p></div>
                <div><p class="px-4">{{ $data->nights }}</p></div>
            </div>

            <div class="d-flex justify-content-between text-16">
                <div>
                    <p class="px-4">{!! $data->price_list->per_night_price_with_symbol !!} x {{ $data->nights }} {{ __('nights') }}</p>
                </div>
                <div><p class="px-4">{!! $data->price_list->total_night_price_with_symbol !!}</p></div>
            </div>

            @if ($data->price_list->service_fee)
                <div class="d-flex justify-content-between text-16">
                    <div><p class="px-4">{{ __('Service fee') }}</p></div>
                    <div><p class="px-4">{!! $data->price_list->service_fee_with_symbol !!}</p></div>
                </div>
            @endif

            @if ($data->price_list->additional_guest)
                <div class="d-flex justify-content-between text-16">
                    <div><p class="px-4">{{ __('Additional Guest fee') }}</p></div>
                    <div><p class="px-4">{!! $data->price_list->additional_guest_fee_with_symbol !!}</p></div>
                </div>
            @endif

            @if ($data->price_list->security_fee)
                <div class="d-flex justify-content-between text-16">
                    <div><p class="px-4">{{ __('Security deposit') }}</p></div>
                    <div><p class="px-4">{!! $data->price_list->security_fee_with_symbol !!}</p></div>
                </div>
            @endif

            @if ($data->price_list->cleaning_fee)
                <div class="d-flex justify-content-between text-16">
                    <div><p class="px-4">{{ __('Cleaning fee') }}</p></div>
                    <div><p class="px-4">{!! $data->price_list->cleaning_fee_with_symbol !!}</p></div>
                </div>
            @endif

            @if ($data->price_list->iva_tax)
                <div class="d-flex justify-content-between text-16">
                    <div><p class="px-4">{{ __('I.V.A Tax') }}</p></div>
                    <div><p class="px-4">{!! $data->price_list->iva_tax_with_symbol !!}</p></div>
                </div>
            @endif

            @if ($data->price_list->accomodation_tax)
                <div class="d-flex justify-content-between text-16">
                    <div><p class="px-4">{{ __('Accommodation Tax') }}</p></div>
                    <div><p class="px-4">{!! $data->price_list->accomodation_tax_with_symbol !!}</p></div>
                </div>
            @endif
            <hr>

            <div class="d-flex justify-content-between font-weight-700 text-16">
                <div><p class="px-4">{{ __('Total') }}</p></div>
                <div><p class="px-4">{!! $data->price_list->total_with_symbol !!}</p></div>
            </div>
        </div>
    </div>
</div>
