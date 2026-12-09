{{-- Pantalla de pago de Pago Móvil. Los datos del destinatario provienen de la configuración guardada en el servidor. --}}
@extends('gateway::manual.layout')

@section('manual_recipient')
    <div class="reda-pm-destinatario">
        <div class="reda-pm-destinatario__cabecera">
            @if ($logoUrl)
                <img class="reda-pm-destinatario__logo" src="{{ $logoUrl }}" alt="{{ $title }}">
            @else
                <span class="reda-pm-destinatario__logo reda-pm-destinatario__logo--alterno" aria-hidden="true">
                    <i class="fas fa-mobile-alt"></i>
                </span>
            @endif
            <div>
                <div class="reda-pm-destinatario__nombre">{{ $title }}</div>
                <div class="reda-pm-destinatario__sub">{{ __('Make the payment from your bank app and attach the receipt below.') }}</div>
            </div>
        </div>

        <dl class="reda-pm-datos">
            <div class="reda-pm-datos__fila">
                <dt>{{ __('Receiving bank') }}</dt>
                <dd>{{ $bankName }} <span class="text-muted">({{ $bankCode }})</span></dd>
            </div>
            <div class="reda-pm-datos__fila">
                <dt>{{ __('Phone number') }}</dt>
                <dd>
                    <span>{{ $settings->phone }}</span>
                    <button type="button" class="reda-pm-copiar" data-reda-copiar="{{ $settings->phone }}" aria-label="{{ __('Copy') }}">
                        <i class="far fa-copy"></i> {{ __('Copy') }}
                    </button>
                </dd>
            </div>
            <div class="reda-pm-datos__fila">
                <dt>{{ __('Identity document') }}</dt>
                <dd>
                    <span>{{ $settings->document }}</span>
                    <button type="button" class="reda-pm-copiar" data-reda-copiar="{{ $settings->document }}" aria-label="{{ __('Copy') }}">
                        <i class="far fa-copy"></i> {{ __('Copy') }}
                    </button>
                </dd>
            </div>
            @if (filled($settings->holder ?? null))
                <div class="reda-pm-datos__fila">
                    <dt>{{ __('Account holder') }}</dt>
                    <dd>{{ $settings->holder }}</dd>
                </div>
            @endif
        </dl>

        @if ($qrUrl)
            <div class="reda-pm-qr">
                <img src="{{ $qrUrl }}" alt="{{ __('QR code') }}" class="reda-pm-qr__imagen">
                <button type="button" class="reda-pm-copiar" data-toggle="modal" data-target="#modalQrPagoMovil">
                    <i class="fas fa-search-plus"></i> {{ __('Enlarge QR') }}
                </button>
            </div>

            <div class="modal fade" id="modalQrPagoMovil" tabindex="-1" role="dialog" aria-label="{{ __('QR code') }}" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered" role="document">
                    <div class="modal-content">
                        <div class="modal-body text-center">
                            <img src="{{ $qrUrl }}" alt="{{ __('QR code') }}" class="reda-pm-qr__ampliado">
                        </div>
                    </div>
                </div>
            </div>
        @endif
    </div>
@endsection
