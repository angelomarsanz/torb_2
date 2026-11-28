{{--
    Herramienta de pruebas para reiniciar mediaciones o también reservaciones de alojamiento.
    La autorización, la validación y la eliminación se ejecutan en el servidor.
    Advierte sobre solicitudes y adjuntos, incluso si hay mediaciones en curso.
--}}
@extends('admin.template')

@section('main')
<div class="content-wrapper" id="reinicio-mediaciones-admin">
    <section class="content-header">
        <h1>{{ $reinicioCompleto ? __('Reiniciar reservaciones y mediaciones') : __('Reiniciar mediaciones') }}</h1>
        @include('admin.common.breadcrumb')
    </section>
    <section class="content">
        <div class="card box box-solid">
            <div class="card-body box-body">
                <div class="alert alert-danger">
                    {{ $reinicioCompleto ? __('Esta operación es destructiva e irreversible. Respalde la base de datos y los archivos y detenga usuarios, pagos, chat, mediaciones y procesos automáticos durante el reinicio.') : __('Esta operación es destructiva e irreversible. Haga un respaldo actualizado y realícela únicamente durante una ventana sin usuarios ni procesos de mediación o chat.') }}
                </div>
                @if ($reinicioCompleto)
                    <p>{{ __('Se borrarán todas las reservas de alojamiento y consultas, incluso activas; sus conversaciones, reseñas, pagos, retiros, penalizaciones y comprobantes. Se pondrán a cero todas las billeteras.') }}</p>
                    <p>{{ __('Se eliminarán todos los bloqueos de fechas, incluidos los manuales y externos, junto con los precios y restricciones guardados en esas fechas. Los calendarios externos pueden volver a bloquearlas al sincronizarse.') }}</p>
                    <p>{{ __('Se conservarán las propiedades, los negocios y sus reservaciones. Los pagos externos y correos enviados no se pueden deshacer.') }}</p>
                    <p>{{ __('Se eliminarán los comprobantes registrados y los archivos huérfanos con el nombre generado por el sistema; los demás archivos no identificables se conservarán.') }}</p>
                @else
                    <p>{{ __('Se eliminarán mediaciones, avisos, alertas y mensajes identificados con certeza. Se conservarán la configuración, las reservas y los mensajes históricos de origen ambiguo.') }}</p>
                @endif
                <p>{{ __('También se eliminarán las solicitudes de información y sus adjuntos, incluso en mediaciones que estén en curso. Los archivos que no se puedan eliminar quedarán pendientes de revisión.') }}</p>
                <p>{{ __('Los correos ya enviados no pueden retirarse. Si existe una tabla histórica de respaldo, sus registros y los adjuntos se conservarán por precaución.') }}</p>
                <button type="button" class="btn btn-danger" data-bs-toggle="modal" data-bs-target="#modal-reinicio-mediaciones">{{ $reinicioCompleto ? __('Reiniciar reservaciones y mediaciones') : __('Reiniciar mediaciones') }}</button>
                <div id="resultado-reinicio" class="mt-3" role="status" aria-live="polite"></div>
            </div>
        </div>
    </section>

    <div class="modal fade" id="modal-reinicio-mediaciones" tabindex="-1" aria-labelledby="titulo-reinicio-mediaciones" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content">
                <form id="form-reinicio-mediaciones" action="{{ route($reinicioCompleto ? 'reda.admin.pruebas.reservaciones.reiniciar' : 'reda.admin.pruebas.mediaciones.reiniciar') }}" method="POST" data-frase="{{ $reinicioCompleto ? 'Estoy seguro de reiniciar las reservaciones y mediaciones' : 'Estoy seguro de reiniciar las mediaciones' }}">
                    @csrf
                    <div class="modal-header">
                        <h2 class="modal-title fs-5" id="titulo-reinicio-mediaciones">{{ $reinicioCompleto ? __('Confirmar reinicio de reservaciones y mediaciones') : __('Confirmar reinicio de mediaciones') }}</h2>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Cerrar') }}"></button>
                    </div>
                    <div class="modal-body">
                        <p class="text-danger fw-bold">{{ __('Esta acción borrará información y no se puede deshacer. Asegúrese de tener un respaldo y de que no haya actividad de mediaciones o chat.') }}</p>
                        <p>{{ __('Seleccione únicamente las cuentas que desea reactivar. Un aviso por mediaciones no demuestra que esa haya sido la única causa de su inactividad; verifique cada caso.') }}</p>
                        @forelse ($usuarios as $usuario)
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="usuarios[]" value="{{ $usuario->id }}" id="reactivar-usuario-{{ $usuario->id }}">
                                <label class="form-check-label" for="reactivar-usuario-{{ $usuario->id }}">{{ $usuario->first_name }} {{ $usuario->last_name }} ({{ $usuario->email }}) — ID {{ $usuario->id }}</label>
                            </div>
                        @empty
                            <p>{{ __('No hay cuentas inactivas elegibles para reactivar.') }}</p>
                        @endforelse
                        <label class="form-label mt-3" for="confirmacion-reinicio">{{ $reinicioCompleto ? __('Escriba exactamente: Estoy seguro de reiniciar las reservaciones y mediaciones') : __('Escriba exactamente: Estoy seguro de reiniciar las mediaciones') }}</label>
                        <input class="form-control" id="confirmacion-reinicio" name="confirmacion" type="text" autocomplete="off" required>
                        <div id="estado-reinicio" class="mt-3" role="status" aria-live="polite"></div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-default" data-bs-dismiss="modal">{{ __('Cancelar') }}</button>
                        <button type="submit" class="btn btn-danger" id="confirmar-reinicio">{{ __('Confirmar reinicio') }}</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@stop
