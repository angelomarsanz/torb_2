{{-- Muestra complementos y respuestas privadas autorizadas junto a su solicitud en los chats. --}}
@php
    $baseArchivo = $administrador ? 'admin/reda/disputas/informacion-adicional/archivo/' : 'reda/informacion-mediacion/archivo/';
    $nombreDestinatario = trim(($destinatario->first_name ?? '') . ' ' . ($destinatario->last_name ?? ''));
@endphp
@if ($administrador)
    <div class="mt-2"><strong>{{ __('Solicitud para') }}:</strong> {{ $nombreDestinatario ?: __('Usuario') }}</div>
@endif
@foreach ($complementos as $archivo)
    <a class="d-block" style="overflow-wrap:anywhere" href="{{ url($baseArchivo . $archivo->id) }}" target="_blank" rel="noopener noreferrer">{{ $archivo->nombre }}</a>
@endforeach
@foreach ($respuestas as $respuesta)
    <div class="border rounded p-2 mt-2" style="overflow-wrap:anywhere">
        <strong>{{ __('Respuesta privada') }}</strong>
        @if ($respuesta->created_at)
            <small class="d-block text-muted">{{ \Carbon\Carbon::parse($respuesta->created_at)->format('d/m/Y H:i') }}</small>
        @endif
        @if ($respuesta->respuesta !== null && $respuesta->respuesta !== '')
            <div style="white-space:pre-wrap">{{ $respuesta->respuesta }}</div>
        @endif
        @foreach ($adjuntos->where('respuesta_id', $respuesta->id) as $archivo)
            <a class="d-block" href="{{ url($baseArchivo . $archivo->id) }}" target="_blank" rel="noopener noreferrer">{{ $archivo->nombre }}</a>
        @endforeach
    </div>
@endforeach
@foreach ($adjuntos->whereNull('respuesta_id') as $archivo)
    <div class="border rounded p-2 mt-2" style="overflow-wrap:anywhere">
        <strong>{{ __('Archivo de respuesta anterior') }}</strong>
        <a class="d-block" href="{{ url($baseArchivo . $archivo->id) }}" target="_blank" rel="noopener noreferrer">{{ $archivo->nombre }}</a>
    </div>
@endforeach
