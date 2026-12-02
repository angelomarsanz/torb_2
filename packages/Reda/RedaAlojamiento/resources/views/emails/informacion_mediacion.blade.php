{{-- Correo de solicitud o aviso de respuesta privada de información adicional de mediación. --}}
<p>{{ __('Información adicional de mediación') }} #{{ $disputa->id }}</p>
@if ($correo->tipo === 'solicitud')
    <p>{{ $solicitud->solicitud }}</p>
    <p>{{ __('Consulte el enlace para conocer el plazo vigente y responder.') }}</p>
    <p><a href="{{ $enlace }}">{{ __('Responder solicitud') }}</a></p>
@else
    <p>{{ __('El usuario :nombre respondió a una solicitud de información.', ['nombre' => trim(($usuario->first_name ?? '') . ' ' . ($usuario->last_name ?? ''))]) }}</p>
    <p><a href="{{ $enlace }}">{{ __('Ver alertas') }}</a></p>
@endif
