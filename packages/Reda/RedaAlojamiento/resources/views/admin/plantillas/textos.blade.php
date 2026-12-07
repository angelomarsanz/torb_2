{{-- Editor de plantillas con panel de datos de reserva también para respuestas y solicitudes de mediación. --}}
@extends('admin.template')

@section('main')
<div class="content-wrapper" id="plantillas-textos" data-estilos-editor="{{ asset('public/css/reda/admin/general/reda-admin-general-main.min.css') }}?v={{ time() }}">
    <section class="content-header">
        <h1>{{ __('Plantillas de textos') }}</h1>
    </section>
    <section class="content">
        @if (session('estado_plantilla'))
            <div class="alert alert-success" role="status">{{ session('estado_plantilla') }}</div>
        @endif
        @if ($errors->any())
            <div class="alert alert-danger" role="alert">
                <ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        @endif
        <div class="reda-plantillas-disposicion">
            <aside class="card reda-plantillas-lista">
                <div class="card-body">
                    <h2 class="h5">{{ __('Tipos de texto') }}</h2>
                    <div class="list-group mb-3">
                        <a class="list-group-item list-group-item-action {{ $contexto === \Reda\RedaAlojamiento\Models\PlantillaTexto::CONTEXTO_RESERVA ? 'active' : '' }}" href="{{ route('reda.admin.plantillas.textos', ['contexto' => \Reda\RedaAlojamiento\Models\PlantillaTexto::CONTEXTO_RESERVA]) }}">{{ __('Reserva inicial') }}</a>
                        <a class="list-group-item list-group-item-action {{ $contexto === \Reda\RedaAlojamiento\Models\PlantillaTexto::CONTEXTO_PAGO ? 'active' : '' }}" href="{{ route('reda.admin.plantillas.textos', ['contexto' => \Reda\RedaAlojamiento\Models\PlantillaTexto::CONTEXTO_PAGO]) }}">{{ __('Confirmación de pago') }}</a>
                        <a class="list-group-item list-group-item-action {{ $contexto === \Reda\RedaAlojamiento\Models\PlantillaTexto::CONTEXTO_MEDIACION ? 'active' : '' }}" href="{{ route('reda.admin.plantillas.textos', ['contexto' => \Reda\RedaAlojamiento\Models\PlantillaTexto::CONTEXTO_MEDIACION]) }}">{{ __('Respuestas de mediación') }}</a>
                        <a class="list-group-item list-group-item-action {{ $contexto === \Reda\RedaAlojamiento\Models\PlantillaTexto::CONTEXTO_SOLICITUD_INFORMACION ? 'active' : '' }}" href="{{ route('reda.admin.plantillas.textos', ['contexto' => \Reda\RedaAlojamiento\Models\PlantillaTexto::CONTEXTO_SOLICITUD_INFORMACION]) }}">{{ __('Solicitudes de información adicional') }}</a>
                    </div>
                    <h3 class="h6">{{ $contexto === \Reda\RedaAlojamiento\Models\PlantillaTexto::CONTEXTO_RESERVA ? __('Reserva inicial') : ($contexto === \Reda\RedaAlojamiento\Models\PlantillaTexto::CONTEXTO_MEDIACION ? __('Respuestas de mediación') : ($contexto === \Reda\RedaAlojamiento\Models\PlantillaTexto::CONTEXTO_SOLICITUD_INFORMACION ? __('Solicitudes de información adicional') : __('Confirmación de pago'))) }}</h3>
                    <a class="btn btn-outline-primary btn-sm mb-3" href="{{ route('reda.admin.plantillas.textos', ['contexto' => $contexto]) }}">{{ __('Nueva opción') }}</a>
                    <div class="list-group">
                        @forelse ($plantillas as $plantilla)
                            <a class="list-group-item list-group-item-action {{ $seleccionada && $seleccionada->id === $plantilla->id ? 'active' : '' }}"
                               href="{{ route('reda.admin.plantillas.textos', ['contexto' => $contexto, 'editar' => $plantilla->id, 'page' => $plantillas->currentPage()]) }}">
                                {{ $plantilla->nombre }} <small>({{ $plantilla->orden }})</small>
                            </a>
                        @empty
                            <p>{{ __('Todavía no hay opciones de texto.') }}</p>
                        @endforelse
                    </div>
                    {{ $plantillas->links('reda-alojamiento::admin.general.paginacion') }}
                </div>
            </aside>
            <main class="card reda-plantillas-editor">
                <div class="card-body">
                    <h2 class="h5">{{ $seleccionada ? __('Editar opción') : __('Nueva opción') }}</h2>
                    <p class="text-muted">{{ in_array($contexto, [\Reda\RedaAlojamiento\Models\PlantillaTexto::CONTEXTO_MEDIACION, \Reda\RedaAlojamiento\Models\PlantillaTexto::CONTEXTO_SOLICITUD_INFORMACION], true) ? __('Los textos se envían en texto plano; los estilos no se enviarán.') : __('El huésped recibirá texto plano; los estilos no se enviarán.') }}</p>
                    @if ($contexto === \Reda\RedaAlojamiento\Models\PlantillaTexto::CONTEXTO_SOLICITUD_INFORMACION)
                        <p class="text-muted small">{{ __('La solicitud no puede superar 10000 caracteres.') }}</p>
                    @endif
                    <form id="form-plantilla-texto" action="{{ route('reda.admin.plantillas.guardar') }}" method="POST">
                        @csrf
                        <input type="hidden" name="contexto" value="{{ $contexto }}">
                        <input type="hidden" name="id" value="{{ old('id', $seleccionada->id ?? '') }}">
                        <label class="form-label" for="nombre-plantilla">{{ __('Nombre de la opción') }}</label>
                        <input class="form-control mb-3" id="nombre-plantilla" name="nombre" maxlength="191" required value="{{ old('nombre', $seleccionada->nombre ?? '') }}">
                        <label class="form-label" for="orden-plantilla">{{ __('Orden') }}</label>
                        <input class="form-control mb-3" id="orden-plantilla" name="orden" type="number" min="0" max="999999" required value="{{ old('orden', $seleccionada->orden ?? 0) }}">
                        <p class="text-muted small">{{ __('La opción con el menor orden aparece primero. Si hay empate, se usa el orden de creación.') }}</p>
                        <label class="form-label" for="contenido-plantilla">{{ __('Texto') }}</label>
                        <textarea class="form-control" id="contenido-plantilla" name="contenido" rows="12">{{ old('contenido', $seleccionada->contenido ?? '') }}</textarea>
                        <button class="btn btn-primary mt-3" type="submit">{{ __('Guardar opción') }}</button>
                    </form>
                    @if ($seleccionada)
                        <form class="mt-2 reda-eliminar-plantilla" action="{{ route('reda.admin.plantillas.eliminar', $seleccionada->id) }}" method="POST">
                            @csrf @method('DELETE')
                            <input type="hidden" name="contexto" value="{{ $contexto }}">
                            <button class="btn btn-outline-danger" type="submit">{{ __('Eliminar opción') }}</button>
                        </form>
                    @endif
                </div>
            </main>
        </div>
        <aside class="reda-variables-flotante" aria-labelledby="reda-variables-titulo">
            <div class="reda-variables-agarradera" id="reda-variables-titulo" tabindex="0" aria-label="{{ __('Mover ventana de datos con las flechas') }}">{{ __('Datos de la reserva') }} <span aria-hidden="true">⋮⋮</span></div>
            <div class="reda-variables-cuerpo">
                <p class="small text-muted mb-2">{{ __('Seleccione un dato para añadirlo al final del texto. Después puede moverlo o eliminarlo.') }}</p>
                <label class="visually-hidden" for="reda-variable-seleccion">{{ __('Seleccione un dato') }}</label>
                <select class="form-select" id="reda-variable-seleccion" disabled>
                    <option value="">{{ __('Seleccione un dato') }}</option>
                    <option value="{anfitrion}">{{ __('Nombre del anfitrión') }}</option>
                    <option value="{huesped}">{{ __('Nombre del huésped') }}</option>
                    <option value="{alojamiento}">{{ __('Alojamiento') }}</option>
                    <option value="{llegada}">{{ __('Fecha de llegada') }}</option>
                    <option value="{salida}">{{ __('Fecha de salida') }}</option>
                    <option value="{adultos}">{{ __('Adultos') }}</option>
                    <option value="{ninos}">{{ __('Niños') }}</option>
                    <option value="{total_personas}">{{ __('Total de personas') }}</option>
                    <option value="{pais}">{{ __('País') }}</option>
                    <option value="{metodo_pago}">{{ __('Método de pago') }}</option>
                </select>
                <p class="small text-danger mt-2 mb-0" id="reda-variables-aviso" role="status"></p>
            </div>
        </aside>
    </section>
</div>
@endsection

@push('scripts')
<script src="{{ asset('public/backend/plugins/ckeditor/ckeditor.js') }}"></script>
<script src="{{ asset('public/js/reda/admin/vistas/plantillas/textos.min.js') }}?v={{ time() }}"></script>
@endpush
