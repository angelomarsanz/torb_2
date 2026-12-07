@extends('template')
@push('css')
    <link rel="stylesheet" type="text/css" href="{{ asset('public/css/daterangepicker.min.css') }}" />
    <link rel="stylesheet" type="text/css" href="{{ asset('public/css/glyphicon.css') }}" />
    <link rel="stylesheet" type="text/css" href="{{ asset('public/js/ninja/ninja-slider.min.css') }}" />
    <style>
        .sp-gallery {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 8px;
            height: 420px;
            overflow: hidden;
            border-radius: 12px;
        }

        .sp-gallery-main,
        .sp-gallery-thumb,
        .sp-gallery-mobile-item {
            background-position: center;
            background-size: cover;
            cursor: pointer;
        }

        .sp-gallery-main {
            height: 100%;
        }

        .sp-gallery-side {
            display: grid;
            grid-template-columns: 1fr 1fr;
            grid-template-rows: 1fr 1fr;
            gap: 8px;
        }

        .sp-gallery-thumb {
            position: relative;
            border-radius: 4px;
        }

        .sp-gallery-thumb--empty {
            background: #f5f5f5;
            cursor: default;
        }

        .sp-gallery-more,
        .sp-gallery-counter {
            position: absolute;
            right: 12px;
            bottom: 12px;
            padding: 6px 12px;
            border-radius: 20px;
            background: rgba(0, 0, 0, .65);
            color: #fff;
        }

        .sp-gallery-mobile {
            display: none;
        }

        @media (max-width: 991.98px) {
            .sp-gallery {
                display: none !important;
            }

            .sp-gallery-mobile {
                position: relative;
                display: block !important;
                overflow: hidden;
                border-radius: 12px;
            }

            .sp-gallery-mobile-track {
                display: flex;
                gap: 6px;
                overflow-x: auto;
                scroll-snap-type: x mandatory;
                -webkit-overflow-scrolling: touch;
            }

            .sp-gallery-mobile-item {
                flex: 0 0 88%;
                height: 300px;
                border-radius: 12px;
                scroll-snap-align: start;
            }
        }

        @media (max-width: 575px) {
            .sp-gallery-mobile-item {
                flex-basis: 94%;
                height: 200px;
            }
        }
    </style>
@endpush

@section('main')

<input type="hidden" id="front_date_format_type" value="{{ Session::get('front_date_format_type') }}">

{{-- ============================================================ --}}
{{-- 1. HERO / GALERÍA --}}
{{-- ============================================================ --}}
<section class="sp-hero">
    <div class="container-fluid container-fluid-90">

        {{-- Galería desktop (grid Airbnb: 1 grande + 4 pequeñas) --}}
        <div class="sp-gallery">
            @php
                $photos = $result->property_photos;
                $totalPhotos = $photos->count();
                $primeraFoto = $photos->first();
                $fotoPrincipal = $primeraFoto && $primeraFoto->photo
                    ? url('public/images/property/' . $result->id . '/' . $primeraFoto->photo)
                    : $result->cover_photo;
            @endphp

            <div class="sp-gallery-main" @if ($totalPhotos > 0) onclick="lightbox(0)" @endif
                 style="background-image:url('{{ $fotoPrincipal }}');">
            </div>

            <div class="sp-gallery-side">
                @for ($i = 1; $i <= 4; $i++)
                    @if (isset($photos[$i]))
                        <div class="sp-gallery-thumb" onclick="lightbox({{ $i }})"
                             style="background-image:url('{{ url('public/images/property/' . $result->id . '/' . $photos[$i]->photo) }}');">
                            @if ($i === 4 && $totalPhotos > 5)
                                <span class="sp-gallery-more">+{{ $totalPhotos - 5 }} fotos</span>
                            @endif
                        </div>
                    @else
                        <div class="sp-gallery-thumb sp-gallery-thumb--empty"></div>
                    @endif
                @endfor
            </div>
        </div>

        {{-- Galería móvil/tablet: carrusel horizontal con scroll-snap --}}
        <div class="sp-gallery-mobile">
            <div class="sp-gallery-mobile-track">
                @foreach ($photos as $idx => $p)
                    <div class="sp-gallery-mobile-item" onclick="lightbox({{ $idx }})"
                         style="background-image:url('{{ url('public/images/property/' . $result->id . '/' . $p->photo) }}');">
                    </div>
                @endforeach
            </div>
            @if ($totalPhotos > 0)
                <span class="sp-gallery-counter">{{ $totalPhotos }} fotos</span>
            @endif
        </div>

    </div>
</section>

{{-- ============================================================ --}}
{{-- CONTENEDOR DE 2 COLUMNAS: principal + sidebar reserva --}}
{{-- ============================================================ --}}
<div class="container-fluid container-fluid-90 sp-body">
    <div class="row">

        {{-- ===================== COLUMNA PRINCIPAL ===================== --}}
        <div class="col-lg-8 col-xl-9">

            {{-- ---------- 2. TÍTULO + DIRECCIÓN + INFO ICONOS ---------- --}}
            <header class="sp-title-block">
                <div class="sp-title-row">
                    <h1 class="sp-title">{{ $result->name }}</h1>

                    {{-- Botón favorito (Guardar): fuera de la tarjeta lateral de reserva --}}
                    <div class="sp-save-wrap">
                        @auth
                            <a class="book_mark_change sp-save-btn"
                               data-status="{{ $result->book_mark }}"
                               data-id="{{ $result->id }}"
                               style="color:{{ ($result->book_mark == true) ? 'var(--primary-color)' : 'var(--text-dark)' }};">
                                <i class="fas fa-heart"></i>
                                <span class="sp-save-label">{{ __('Save') }}</span>
                            </a>
                        @else
                            <a class="book_mark_change sp-save-btn" data-id="{{ $result->id }}">
                                <i class="fas fa-heart"></i>
                                <span class="sp-save-label">{{ __('Save') }}</span>
                            </a>
                        @endauth
                    </div>
                </div>

                <div class="sp-title-meta">
                    <span class="sp-meta-item">
                        <i class="fa fa-star sp-star"></i>
                        <strong>{{ $result->avg_rating ? sprintf("%.1f", $result->avg_rating) : '0.0' }}</strong>
                        <span class="sp-meta-muted">({{ $result->guest_review }})</span>
                    </span>
                    <span class="sp-meta-dot">·</span>
                    <span class="sp-meta-item">
                        <i class="fas fa-map-marker-alt"></i>
                        {{ $result->property_address->city }}@if($result->property_address->city !=''),@endif
                        {{ $result->property_address->state }}@if($result->property_address->state !=''),@endif
                        {{ $result->property_address->countries->name }}
                    </span>
                </div>

                {{-- Iconos de capacidades (modernos, como en home) --}}
                <div class="sp-capacity-grid">
                    <div class="sp-capacity-item">
                        <i class="fa fa-home"></i>
                        <span>{{ $result->space_type_name }}</span>
                    </div>
                    <div class="sp-capacity-item">
                        <i class="fa fa-users"></i>
                        <span>{{ $result->accommodates }} {{ __('Guests') }}</span>
                    </div>
                    <div class="sp-capacity-item">
                        <i class="fa fa-bed"></i>
                        <span>{{ $result->beds }} {{ __('Beds') }}</span>
                    </div>
                    <div class="sp-capacity-item">
                        <i class="fa fa-bath"></i>
                        <span>{{ $result->bathrooms }} {{ __('Bathrooms') }}</span>
                    </div>
                </div>
            </header>

            <hr class="sp-divider">

            {{-- ---------- 3. INFORMACIÓN DEL ALOJAMIENTO ---------- --}}

            {{-- Descripción --}}
            @if ($result->property_description->summary)
                <section class="sp-section">
                    <h2 class="sp-section-title">{{ __('About this listing') }}</h2>
                    <p class="sp-text">{{ $result->property_description->summary }}</p>
                </section>
            @endif

            {{-- The Space --}}
            <section class="sp-section">
                <h2 class="sp-section-title">{{ __('The Space') }}</h2>
                <div class="sp-grid-2">
                    @if ($result?->bed_types?->name != NULL)
                        <div class="sp-info-row"><strong>{{ __('Bed type') }}:</strong> {{ $result?->bed_types?->name }}</div>
                    @endif
                    <div class="sp-info-row"><strong>{{ __('Property type') }}:</strong> {{ $result?->property_type_name }}</div>
                    <div class="sp-info-row"><strong>{{ __('Accommodates') }}:</strong> {{ $result?->accommodates }}</div>
                    <div class="sp-info-row"><strong>{{ __('Bedrooms') }}:</strong> {{ $result?->bedrooms }}</div>
                    <div class="sp-info-row"><strong>{{ __('Bathrooms') }}:</strong> {{ $result?->bathrooms }}</div>
                    <div class="sp-info-row"><strong>{{ __('Beds') }}:</strong> {{ $result?->beds }}</div>
                </div>
            </section>

            {{-- Amenities --}}
            <section class="sp-section">
                <h2 class="sp-section-title">{{ __('Amenities') }}</h2>
                @if (count($amenities) != 0)
                    <div class="sp-amenities-grid">
                        @php $i = 1 @endphp
                        @foreach ($amenities as $all_amenities)
                            @if ($i <= 10)
                                <div class="sp-amenity">
                                    <i class="icon icon-{{ $all_amenities->symbol }} sp-amenity-icon"></i>
                                    <span>
                                        @if ($all_amenities->status == null)
                                            <del>{{ $all_amenities->title }}</del>
                                        @else
                                            {{ $all_amenities->title }}
                                        @endif
                                    </span>
                                </div>
                            @endif
                            @php $i++ @endphp
                        @endforeach
                    </div>
                    @if ($i > 10)
                        <button type="button" class="sp-btn-outline mt-3"
                                data-toggle="modal" data-target="#exampleModalCenter">
                            + {{ __('More') }} {{ __('Amenities') }}
                        </button>
                    @endif
                @else
                    <p class="sp-text-muted">{{ __('There is no Amenities') }}</p>
                @endif
            </section>

            {{-- Prices --}}
            <section class="sp-section">
                <h2 class="sp-section-title">{{ __('Prices') }}</h2>
                <div class="sp-grid-2">
                    <div class="sp-info-row">
                        <strong>{{ __('Extra people') }}:</strong>
                        @if ($result->property_price->guest_fee != 0)
                            {!! __(':x / night after the', ['x' => moneyFormat($symbol, $result->property_price->guest_fee)]) !!}
                            {{ __(':x guest', ['x' => $result->property_price->guest_after]) }}
                        @else
                            {{ __('No Charge') }}
                        @endif
                    </div>
                    <div class="sp-info-row">
                        <strong>{{ __('Weekly discount') }}:</strong>
                        {!! moneyFormat($symbol, $result->property_price->weekly_discount) !!} / {{ __('week') }}
                    </div>
                    <div class="sp-info-row">
                        <strong>{{ __('Monthly discount') }}:</strong>
                        {!! moneyFormat($symbol, $result->property_price->monthly_discount) !!} / {{ __('month') }}
                    </div>
                    @if ($result->property_price->weekend_price > 0)
                        <div class="sp-info-row">
                            <strong>{{ __('Weekend pricing') }}:</strong>
                            {!! $symbol !!}{{ $result->property_price->weekend_price }} / {{ __('Weekend Night') }}
                        </div>
                    @endif
                </div>
            </section>

            {{-- Safety Features --}}
            @if (count($safetyAmenities) != 0)
                <section class="sp-section">
                    <h2 class="sp-section-title">{{ __('Safety Features') }}</h2>
                    <div class="sp-amenities-grid">
                        @php $i = 1 @endphp
                        @foreach ($safetyAmenities as $row_safety)
                            @if ($i <= 10)
                                <div class="sp-amenity">
                                    <i class="icon icon-{{ $row_safety->symbol }} sp-amenity-icon"></i>
                                    <span>
                                        @if ($row_safety->status == null)
                                            <del>{{ $row_safety->title }}</del>
                                        @else
                                            {{ $row_safety->title }}
                                        @endif
                                    </span>
                                </div>
                            @endif
                            @php $i++ @endphp
                        @endforeach
                    </div>
                    @if ($i > 10)
                        <button type="button" class="sp-btn-outline mt-3" data-toggle="modal" data-target="#safetyModal">
                            + {{ __('More') }} {{ __('Safety Features') }}
                        </button>
                    @endif
                </section>
            @endif

            {{-- Dynamic amenities groups --}}
            @if (count($allNewAmenities) != 0)
                @foreach ($allNewAmenities as $key => $newAmenities)
                    <section class="sp-section">
                        <h2 class="sp-section-title">{{ $key }}</h2>
                        <div class="sp-amenities-grid">
                            @php $i = 1 @endphp
                            @foreach ($newAmenities as $row_safety)
                                @if ($i <= 10)
                                    <div class="sp-amenity">
                                        <i class="fa fa-{{ $row_safety->symbol }} sp-amenity-icon"></i>
                                        <span>
                                            @if ($row_safety->status == null)
                                                <del>{{ $row_safety->title }}</del>
                                            @else
                                                {{ $row_safety->title }}
                                            @endif
                                        </span>
                                    </div>
                                @endif
                                @php $i++ @endphp
                            @endforeach
                        </div>
                        @if ($i > 10)
                            <button type="button" class="sp-btn-outline mt-3"
                                    data-toggle="modal" data-target="#exampleModalCenter_{{ str_replace(" ","-",$key) }}">
                                + {{ __('More') }} {{ $key }}
                            </button>
                        @endif
                    </section>
                @endforeach
            @endif

            {{-- Description long --}}
            @if ($result?->property_description?->about_place !='' ||
                 $result->property_description->place_is_great_for !='' ||
                 $result->property_description->guest_can_access !='' ||
                 $result->property_description->interaction_guests !='' ||
                 $result->property_description->other ||
                 $result->property_description->about_neighborhood ||
                 $result->property_description->get_around)
                <section class="sp-section">
                    <h2 class="sp-section-title">{{ __('Description') }}</h2>

                    @if ($result->property_description->about_place)
                        <h3 class="sp-subtitle">{{ __('About Place') }}</h3>
                        <p class="sp-text">{{ $result->property_description->about_place }}</p>
                    @endif

                    @if ($result->property_description->place_is_great_for)
                        <h3 class="sp-subtitle">{{ __('Place is Great For') }}</h3>
                        <p class="sp-text">{{ $result->property_description->place_is_great_for }}</p>
                    @endif

                    <a href="javascript:void(0)" id="description_trigger" data-rel="description"
                       class="more-btn sp-more-link">+ {{ __('More') }}</a>

                    <div class="d-none" id="description_after">
                        @if ($result->property_description->interaction_guests)
                            <h3 class="sp-subtitle">{{ __('Interaction with Guests') }}</h3>
                            <p class="sp-text">{{ $result->property_description->interaction_guests }}</p>
                        @endif
                        @if ($result->property_description->about_neighborhood)
                            <h3 class="sp-subtitle">{{ __('About Neighborhood') }}</h3>
                            <p class="sp-text">{{ $result->property_description->about_neighborhood }}</p>
                        @endif
                        @if ($result->property_description->guest_can_access)
                            <h3 class="sp-subtitle">{{ __('Guest can Access') }}</h3>
                            <p class="sp-text">{{ $result->property_description->guest_can_access }}</p>
                        @endif
                        @if ($result->property_description->get_around)
                            <h3 class="sp-subtitle">{{ __('Get Around') }}</h3>
                            <p class="sp-text">{{ $result->property_description->get_around }}</p>
                        @endif
                        @if ($result->property_description->other)
                            <h3 class="sp-subtitle">{{ __('Other') }}</h3>
                            <p class="sp-text">{{ $result->property_description->other }}</p>
                        @endif
                        <a href="javascript:void(0)" id="description_less" data-rel="description"
                           class="less-btn sp-more-link">{{ __('- less') }}</a>
                    </div>
                </section>
            @endif

        </div>

        {{-- ===================== SIDEBAR DE RESERVA ===================== --}}
        <div class="col-lg-4 col-xl-3">
            <div class="sp-booking-sticky">
                <div class="sp-booking-card">

                    {{-- #booking-price y #booking-banner los usa el plugin (propiedad_detalle.js): lee el precio de
                         .sp-price-amount, oculta este bloque y lleva el formulario #booking_form al modal de reserva. --}}
                    <div id="booking-price">
                    <div id="booking-banner" class="sp-booking-head">
                        <div class="sp-booking-price">
                            <span class="sp-price-amount">{!! moneyFormat($symbol, numberFormat($result->property_price->price, 2)) !!}</span>
                            <span class="sp-price-unit">
                                <span id="per_night">{{ __('Per Night') }}</span>
                                <span id="per_month" class="display-off">{{ __('Per Month') }}</span>
                            </span>
                        </div>
                    </div>

                    <form accept-charset="UTF-8" method="post"
                          action="{{ url('payments/book/' . $result->id) }}" id="booking_form">
                        {{ csrf_field() }}

                        <div class="sp-booking-fields">
                            <div class="sp-field-row" id="daterange-btn">
                                <div class="sp-field">
                                    <label>{{ __('Check In') }}</label>
                                    <input class="form-control" id="startDate" name="checkin"
                                           value="{{ $checkin ? $checkin : onlyFormat(date('d-m-Y', time() + 86400)) }}"
                                           placeholder="dd-mm-yyyy" type="text" required>
                                </div>
                                <div class="sp-field">
                                    <label>{{ __('Check Out') }}</label>
                                    <input class="form-control" id="endDate" name="checkout"
                                           value="{{ $checkout ? $checkout : onlyFormat(date('d-m-Y', time() + 86400)) }}"
                                           placeholder="dd-mm-yyyy" type="text" required>
                                </div>
                            </div>

                            <div class="sp-field-row sp-field-row--single">
                                <div class="sp-field">
                                    <label>{{ __('Guests') }}</label>
                                    <select id="number_of_guests" class="form-control" name="number_of_guests">
                                        @for ($i = 1; $i <= $result->accommodates; $i++)
                                            <option value="{{ $i }}" {{ $guests == $i ? 'selected' : '' }}>{{ $i }}</option>
                                        @endfor
                                    </select>
                                </div>
                            </div>
                        </div>

                        <input type="hidden" id="property_id" value="{{ $result->id }}">
                        <input type="hidden" id="room_blocked_dates" value="">
                        <input type="hidden" id="calendar_available_price" value="">
                        <input type="hidden" id="room_available_price" value="">
                        <input type="hidden" id="price_tooltip" value="">
                        <input type="hidden" id="url_checkin" value="{{ $checkin }}">
                        <input type="hidden" id="url_checkout" value="{{ $checkout }}">
                        <input type="hidden" id="url_guests" value="{{ $guests }}">
                        <input type="hidden" name="booking_type" id="booking_type" value="{{ $result->booking_type }}">
                        <input id="hosting_id" name="hosting_id" type="hidden" value="{{ $result->id }}">

                        <div id="book_it" class="sp-book-it">
                            <div class="js-subtotal-container booking-subtotal">
                                <div id="loader" class="display-off sp-loader">
                                    <img src="{{ asset('public/front/img/green-loader.gif') }}" alt="loader">
                                </div>

                                <table class="table sp-price-table price_table" id="booking_table">
                                    <tbody>
                                        <tr>
                                            <td><span id="total_night_count">0</span> {{ __('Nights') }}</td>
                                            <td class="text-right">
                                                <span id="total_night_price">0</span>
                                                <span id="custom_price" class="fa fa-info-circle sp-info-icon"
                                                      data-html="true" data-toggle="tooltip" data-placement="top" title=""></span>
                                            </td>
                                        </tr>
                                        <tr>
                                            <td>{{ __('Service Fee') }}</td>
                                            <td class="text-right"><span id="service_fee">0</span></td>
                                        </tr>
                                        <tr class="additional_price">
                                            <td>{{ __('Additional Guest fee') }}</td>
                                            <td class="text-right"><span id="additional_guest">0</span></td>
                                        </tr>
                                        <tr class="security_price">
                                            <td>{{ __('Security Fee') }}</td>
                                            <td class="text-right"><span id="security_fee">0</span></td>
                                        </tr>
                                        <tr class="cleaning_price">
                                            <td>{{ __('Cleaning Fee') }}</td>
                                            <td class="text-right"><span id="cleaning_fee">0</span></td>
                                        </tr>
                                        <tr class="iva_tax">
                                            <td>{{ __('I.V.A Tax') }}</td>
                                            <td class="text-right"><span id="iva_tax">0</span></td>
                                        </tr>
                                        <tr class="accomodation_tax">
                                            <td>{{ __('Accommodation Tax') }}</td>
                                            <td class="text-right"><span id="accomodation_tax">0</span></td>
                                        </tr>
                                        <tr>
                                            <td>{{ __('Discount') }}</td>
                                            <td class="text-right"><span id="discount">0</span></td>
                                        </tr>
                                        <tr class="sp-total-row">
                                            <td><strong>{{ __('Total') }}</strong></td>
                                            <td class="text-right"><strong><span id="total">0</span></strong></td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>

                            <div id="book_it_disabled" class="text-center d-none">
                                <p id="book_it_disabled_message" class="text-danger"></p>
                                <a href="{{ url('search?location=' . $result->property_address->city) }}"
                                   class="sp-btn-outline">{{ __('View Other Listing') }}</a>
                            </div>

                            <div id="minimum_disabled" class="text-center d-none">
                                <p class="text-danger">
                                    {{ __('You have to book minimum') }}
                                    <span id="minimum_disabled_message"></span>
                                    {{ __('night\'s on this date') }}
                                </p>
                                <a href="{{ url('search?location=' . $result->property_address->city) }}"
                                   class="sp-btn-outline">{{ __('View Other Listing') }}</a>
                            </div>

                            <div class="book_btn {{ ($result->host_id == Auth()->user()?->id || $result->status == 'Unlisted') ? 'display-off' : '' }}">
                                @if (($adminPropertyApproval == 'Yes' && $result->is_verified != 'Pending') || $adminPropertyApproval == 'No')
                                    <button type="submit" class="sp-btn-primary" id="save_btn">
                                        <i class="spinner fa fa-spinner fa-spin d-none"></i>
                                        <span class="{{ ($result->booking_type != 'instant') ? '' : 'display-off' }}">
                                            {{ __('Request to Book') }}
                                        </span>
                                        <span class="{{ ($result->booking_type == 'instant') ? '' : 'display-off' }}">
                                            <i class="icon icon-bolt"></i> {{ __('Instant Book') }}
                                        </span>
                                    </button>
                                @endif
                            </div>

                            <p class="sp-disclaimer">{{ __('You’ll be able to review before paying.') }}</p>

                            <div class="sp-share-row">
                                @php
                                    echo '<iframe src="https://www.facebook.com/plugins/share_button.php?href=' . $shareLink . '&layout=button&size=small&mobile_iframe=true&width=73&height=28&appId" width="76" height="28" class="overflow-hidden border-0" scrolling="no" frameborder="0" allowTransparency="true" allow="encrypted-media"></iframe>';
                                @endphp
                                <a class="twitter-share-button" href="https://twitter.com/intent/tweet?text=" . $title data-size="small">Tweet</a>
                                <a href="https://www.linkedin.com/shareArticle?mini=true&url={{ $shareLink }}&title={{ $title }}&summary={{ $result->property_description->summary }}"
                                   onclick="window.open(this.href, 'mywin','left=20,top=20,width=500,height=500,toolbar=1,resizable=0'); return false;"
                                   class="sp-share-btn">
                                    <i class="fab fa-linkedin-in"></i>
                                </a>
                            </div>
                        </div>
                    </form>
                    </div>
                </div>
            </div>
        </div>

    </div>
</div>

{{-- ============================================================ --}}
{{-- 4. RESEÑAS (ancho completo) --}}
{{-- ============================================================ --}}
<section class="container-fluid container-fluid-90 sp-full-section">
    <div class="sp-reviews-header">
        <h2 class="sp-section-title sp-section-title--lg">{{ __('Reviews') }}</h2>
        <p class="sp-section-subtitle">{{ __('What guests say') }}</p>
    </div>

    @if (!$result->reviews->count())
        <div class="sp-empty-box">
            <h3 class="sp-empty-title">{{ __('No Reviews Yet') }}</h3>
            @if ($result->users->reviews->count())
                <p class="sp-text">{{ __('This host has :count review for other properties.', ['count' => $result->users->guest_review]) }}</p>
                <a href="{{ url('users/show/' . $result->users->id) }}" class="sp-btn-outline mt-2">
                    {{ __('View Other Reviews') }}
                </a>
            @endif
        </div>
    @else
        {{-- Summary de categorías --}}
        <div class="sp-review-summary">
            @php
                $ratingItems = [
                    ['label' => __('Accuracy'), 'val' => $result->accuracy_avg_rating],
                    ['label' => __('Location'), 'val' => $result->location_avg_rating],
                    ['label' => __('Communication'), 'val' => $result->communication_avg_rating],
                    ['label' => __('Check In'), 'val' => $result->checkin_avg_rating],
                    ['label' => __('Cleanliness'), 'val' => $result->cleanliness_avg_rating],
                    ['label' => __('Value'), 'val' => $result->value_avg_rating],
                ];
            @endphp
            @foreach ($ratingItems as $item)
                <div class="sp-rating-item">
                    <div class="sp-rating-label">{{ $item['label'] }}</div>
                    <div class="sp-rating-bar">
                        <div class="sp-rating-fill" style="width: {{ ($item['val'] / 5) * 100 }}%"></div>
                    </div>
                    <div class="sp-rating-value">{{ sprintf("%.1f", $item['val']) }}</div>
                </div>
            @endforeach
        </div>

        {{-- Reviews en 2 columnas --}}
        <div class="sp-reviews-grid">
            @foreach ($result->reviews as $row_review)
                @if ($row_review->reviewer == 'guest')
                    <div class="sp-review-card">
                        <div class="sp-review-head">
                            <img src="{{ $row_review->users->profile_src }}" alt="{{ $row_review->users->first_name }}">
                            <div>
                                <a href="{{ url('users/show/' . $row_review->users->id) }}" class="sp-review-author">
                                    {{ $row_review->users->full_name }}
                                </a>
                                <div class="sp-review-date">
                                    <i class="far fa-clock"></i> {{ dateFormat($row_review->date_fy) }}
                                </div>
                            </div>
                        </div>
                        <div class="sp-review-stars">
                            @for ($i = 1; $i <= 5; $i++)
                                <i class="fa fa-star {{ $row_review->rating >= $i ? 'sp-star' : 'sp-star-off' }}"></i>
                            @endfor
                        </div>
                        <p class="sp-review-text">{{ $row_review->message }}</p>
                    </div>
                @endif
            @endforeach
        </div>

        @if ($result->users->reviews->count() - $result->reviews->count())
            <div class="text-center mt-4">
                <a target="blank" href="{{ url('users/show/' . $result->users->id) }}" class="sp-btn-outline">
                    {{ __('View Other Reviews') }}
                </a>
            </div>
        @endif
    @endif
</section>

{{-- ============================================================ --}}
{{-- 5. MAPA (ancho completo) --}}
{{-- ============================================================ --}}
<section class="container-fluid container-fluid-90 sp-full-section">
    <h2 class="sp-section-title sp-section-title--lg">{{ __('Location') }}</h2>
    <p class="sp-section-subtitle">
        {{ $result->property_address->city }}@if($result->property_address->city !=''),@endif
        {{ $result->property_address->state }}@if($result->property_address->state !=''),@endif
        {{ $result->property_address->countries->name }}
    </p>
    <div class="sp-map-wrapper">
        <div id="room-detail-map" class="sp-map"></div>
    </div>
</section>

{{-- ============================================================ --}}
{{-- 6. ANFITRIÓN (ancho completo) --}}
{{-- ============================================================ --}}
<section class="container-fluid container-fluid-90 sp-full-section">
    <h2 class="sp-section-title sp-section-title--lg">{{ __('About the Host') }}</h2>
    <div class="sp-host-card">
        <img src="{{ $result->users->profile_src }}" alt="{{ $result->users->first_name }}" class="sp-host-avatar">
        <div class="sp-host-info">
            <a href="{{ url('users/show/' . $result->host_id) }}" class="sp-host-name">{{ $result->users->full_name }}</a>
            <p class="sp-host-since">{{ __('Member since') }} {{ date('F Y', strtotime($result->users->created_at)) }}</p>
            @if ($result->users->guest_review)
                <p class="sp-host-rating">
                    <i class="fa fa-star sp-star"></i> {{ sprintf("%.1f", $result->avg_rating) }} · {{ $result->users->guest_review }} {{ __('reviews') }}
                </p>
            @endif
        </div>
    </div>
</section>

{{-- ============================================================ --}}
{{-- 7. ALOJAMIENTOS SIMILARES (ancho completo, cards del home) --}}
{{-- ============================================================ --}}
@if (count($similar) != 0)
    <section class="container-fluid container-fluid-90 sp-full-section sp-similar-section">
        <h2 class="sp-section-title sp-section-title--lg">{{ __('Similar Listings') }}</h2>

        <div class="row mt-4">
            @foreach ($similar->slice(0, 8) as $row_similar)
                <div class="col-md-6 col-lg-4 col-xl-3 px-3 pb-3 mt-4">
                    <div class="card h-100 card-shadow card-1">
                        <div class="grid">
                            <a href="{{ url('properties/' . $row_similar->slug) }}" aria-label="{{ $row_similar->name }}">
                                <figure class="effect-milo">
                                    <img src="{{ $row_similar->cover_photo }}" class="room-image-container200" alt="{{ $row_similar->name }}"/>
                                    <figcaption></figcaption>
                                </figure>
                            </a>
                        </div>
                        <div class="card-body p-0">
                            <div class="d-flex align-items-center pt-3 pl-3 pr-3">
                                <div class="profile-img pr-2">
                                    <a href="{{ url('users/show/' . $row_similar->host_id) }}">
                                        <img src="{{ $row_similar->users->profile_src }}" alt="{{ $row_similar->name }}">
                                    </a>
                                </div>
                                <div class="text pl-1">
                                    <a class="text-color text-color-hover" href="{{ url('properties/' . $row_similar->slug) }}">
                                        <p class="text-16 font-weight-700 text mb-0">{{ $row_similar->name }}</p>
                                    </a>
                                    <p class="text-13 mt-1 mb-0 text">
                                        <i class="fas fa-map-marker-alt"></i> {{ $row_similar->property_address->city }}
                                    </p>
                                </div>
                            </div>
                            <div class="review-0 px-3 pt-2 pb-1">
                                <div class="d-flex justify-content-between align-items-center">
                                    <span class="text-13">
                                        <i class="fa fa-star text-14 secondary-text-color"></i>
                                        {{ $row_similar->reviews_count ? $row_similar->avg_rating : 0 }}
                                        ({{ $row_similar->reviews_count }})
                                    </span>
                                    <span class="font-weight-700">
                                        {!! moneyFormat($row_similar->property_price->default_symbol, $row_similar->property_price->price) !!}
                                        <small class="text-muted font-weight-400">/ {{ __('night') }}</small>
                                    </span>
                                </div>
                            </div>
                            <div class="card-footer p-0 border-0 bg-transparent">
                                <div class="d-flex bg-white justify-content-between px-3 pb-2">
                                    <ul class="list-inline mb-0">
                                        <li class="list-inline-item"><i class="fas fa-user-friends"></i> {{ $row_similar->accommodates }}</li>
                                        <li class="list-inline-item"><i class="fas fa-bed"></i> {{ $row_similar->bedrooms }}</li>
                                        <li class="list-inline-item"><i class="fas fa-bath"></i> {{ $row_similar->bathrooms }}</li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </section>
@endif

{{-- ============================================================ --}}
{{-- MODALES (Amenities, Safety, dinámicos) --}}
{{-- ============================================================ --}}
<div class="row">
    <div class="modal fade mt-5 z-index-high" id="exampleModalCenter" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title text-20 text-center font-weight-700 w-100">{{ __('Amenities') }}</h5>
                    <button type="button" class="close text-28 mr-2" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                </div>
                <div class="modal-body pb-5">
                    <div class="row">
                        @php $i = 1 @endphp
                        @foreach ($amenities as $all_amenities)
                            @if ($i >= 11)
                                <div class="col-md-6 mt-3">
                                    <i class="icon icon-{{ $all_amenities->symbol }}"></i>
                                    @if ($all_amenities->status == null) <del>{{ $all_amenities->title }}</del> @else {{ $all_amenities->title }} @endif
                                </div>
                            @endif
                            @php $i++ @endphp
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade mt-5 z-index-high" id="safetyModal" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title text-20 text-center font-weight-700 w-100">{{ __('Safety Features') }}</h5>
                    <button type="button" class="close text-28 mr-2" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                </div>
                <div class="modal-body pb-5">
                    <div class="row">
                        @php $i = 1 @endphp
                        @foreach ($safetyAmenities as $row_safety)
                            @if ($i >= 11)
                                <div class="col-md-6 mt-3">
                                    <i class="icon icon-{{ $row_safety->symbol }}"></i>
                                    @if ($row_safety->status == null) <del>{{ $row_safety->title }}</del> @else {{ $row_safety->title }} @endif
                                </div>
                            @endif
                            @php $i++ @endphp
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </div>

    @foreach ($allNewAmenities as $key => $newAmenities)
        <div class="modal fade mt-5 z-index-high" id="exampleModalCenter_{{ str_replace(' ','-',$key) }}" tabindex="-1" role="dialog" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title text-20 text-center font-weight-700 w-100">{{ $key }}</h5>
                        <button type="button" class="close text-28 mr-2" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                    </div>
                    <div class="modal-body pb-5">
                        <div class="row">
                            @php $a = 1 @endphp
                            @foreach ($newAmenities as $row_safety)
                                @if ($a >= 11)
                                    <div class="col-md-6 mt-3">
                                        <i class="fa fa-{{ $row_safety->symbol }}"></i>
                                        @if ($row_safety->status == null) <del>{{ $row_safety->title }}</del> @else {{ $row_safety->title }} @endif
                                    </div>
                                @endif
                                @php $a++ @endphp
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endforeach
</div>

{{-- Ninja slider (lightbox) --}}
<div class="d-none" id="showSlider">
    <div id="ninja-slider">
        <div class="slider-inner">
            <ul>
                @foreach ($result->property_photos as $row_photos)
                    <li>
                        <a class="ns-img" href="{{ url('public/images/property/' . $result->id . '/' . $row_photos->photo) }}" aria-label="photo"></a>
                    </li>
                @endforeach
            </ul>
            <div id="fsBtn" class="fs-icon" title="Expand/Close"></div>
        </div>
    </div>
</div>

@endsection

@section('validation_script')
    <script type="text/javascript">
        function onGoogleMapsReady() {
            window.googleMapsReady = true;
            initSinglePropertyMap();
        }

        function initSinglePropertyMap() {
            var lat = parseFloat(typeof latitude !== 'undefined' ? latitude : 0);
            var lng = parseFloat(typeof longitude !== 'undefined' ? longitude : 0);
            var mapCenter = { lat: lat, lng: lng };

            var map = new google.maps.Map(document.getElementById('room-detail-map'), {
                center: mapCenter,
                zoom: 14,
                scrollwheel: false,
                mapTypeControl: false,
                streetViewControl: false,
                fullscreenControl: true,
                zoomControl: true,
                styles: []
            });

            new google.maps.Circle({
                strokeColor: '#329793',
                strokeOpacity: 0.8,
                strokeWeight: 2,
                fillColor: '#329793',
                fillOpacity: 0.35,
                map: map,
                center: mapCenter,
                radius: 240
            });
        }
    </script>
    <script type="text/javascript" src="https://maps.googleapis.com/maps/api/js?key={{ config('vrent.google_map_key') }}&libraries=places&loading=async&callback=onGoogleMapsReady" async defer></script>
    @auth
    <script src="{{ asset('public/js/sweetalert.min.js') }}"></script>
    @endauth
    <script type="text/javascript" src="{{ asset('public/js/jquery.validate.min.js') }}"></script>
    <script type="text/javascript" src="{{ asset('public/js/ninja/ninja-slider.js') }}"></script>
    <script type="text/javascript" src="{{ asset('public/js/moment.min.js') }}"></script>
    <script type="text/javascript" src="{{ asset('public/js/daterangepicker.min.js') }}"></script>
    <script type="text/javascript" src="{{ asset('public/js/daterangecustom.js') }}"></script>
    <script type="text/javascript">
        'use strict'
        let back = 0;
        let dateFormat = '{{ $dateFormat }}';
        let getPriceURL = '{{ url("property/get-price") }}';
        var token = "{{ csrf_token() }}";
        let customPriceText = "{{ __('Custom Price') }}";
        let dateText = "{{ __('Date') }}";
        let priceText = "{{ __('Price') }}";
        let symbolText = "{{ $symbol }}";
        let host = "{{ ($result->host_id == Auth()->user()?->id) ? '1' : '' }}";
        let latitude = {{ $result->property_address->latitude }};
        let longitude = {{ $result->property_address->longitude }};
        let user_id = "{{ Auth::id() }}";
        let success = "{{ __('Success') }}";
        let yes = "{{ __('Yes') }}";
        let no = "{{ __('No') }}";
        let add = "{{ __('Add to Favourite List ?') }}";
        let remove = "{{ __('Remove from Favourite List ?') }}";
        let added = "{{ __('Added to favourite list.') }}";
        let removed = "{{ __('Removed from favourite list.') }}";
        const BaseURL = "{{ url('/') }}";
    </script>
    <script type="text/javascript" src="{{ asset('public/js/single-property.min.js') }}"></script>
    <script type="text/javascript" src="{{ asset('public/js/front.min.js') }}"></script>
@endsection