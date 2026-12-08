{{-- Pantalla de pago de Binance - USDT. Los datos del destinatario provienen de la configuración guardada en el servidor. --}}
@extends('gateway::manual.layout')

@section('manual_recipient')
    <div class="reda-pm-destinatario">
        <div class="reda-pm-destinatario__cabecera">
            <span class="reda-pm-destinatario__logo reda-pm-destinatario__logo--binance" aria-hidden="true">
                <i class="fab fa-bitcoin"></i>
            </span>
            <div>
                <div class="reda-pm-destinatario__nombre">{{ $title }}</div>
                <div class="reda-pm-destinatario__sub">{{ __('Send the payment from Binance and attach the receipt below.') }}</div>
            </div>
        </div>

        @if ($payLink)
            <a href="{{ $payLink }}" target="_blank" rel="noopener noreferrer" class="reda-pm-boton-pago">
                <i class="fas fa-external-link-alt"></i> {{ __('Pay on Binance') }}
            </a>
        @endif

        <dl class="reda-pm-datos">
            <div class="reda-pm-datos__fila">
                <dt>{{ __('Binance email') }}</dt>
                <dd>
                    <span>{{ $settings->email }}</span>
                    <button type="button" class="reda-pm-copiar" data-reda-copiar="{{ $settings->email }}" aria-label="{{ __('Copy') }}">
                        <i class="far fa-copy"></i> {{ __('Copy') }}
                    </button>
                </dd>
            </div>
            <div class="reda-pm-datos__fila">
                <dt>{{ __('Binance ID') }}</dt>
                <dd>
                    <span>{{ $settings->binance_id }}</span>
                    <button type="button" class="reda-pm-copiar" data-reda-copiar="{{ $settings->binance_id }}" aria-label="{{ __('Copy') }}">
                        <i class="far fa-copy"></i> {{ __('Copy') }}
                    </button>
                </dd>
            </div>
        </dl>

        @if ($qrUrl)
            <div class="reda-pm-qr">
                <img src="{{ $qrUrl }}" alt="{{ __('QR code') }}" class="reda-pm-qr__imagen">
                <button type="button" class="reda-pm-copiar" data-toggle="modal" data-target="#modalQrBinanceUsdt">
                    <i class="fas fa-search-plus"></i> {{ __('Enlarge QR') }}
                </button>
            </div>

            <div class="modal fade" id="modalQrBinanceUsdt" tabindex="-1" role="dialog" aria-label="{{ __('QR code') }}" aria-hidden="true">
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
