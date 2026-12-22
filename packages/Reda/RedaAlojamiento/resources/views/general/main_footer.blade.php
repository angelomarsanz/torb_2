{{-- Inyecta datos y recursos del área de usuario, disponibilidad de alojamientos, negocios, pagos y funcionalidades generales. --}}

{{-- 1. Traducciones y Variables de Sesión de Laravel a JS --}}
<script>
    // Silenciador de errores de terceros (evita bloqueos por scripts originales)
    window.dateRangeBtn = window.dateRangeBtn || null;

    window.AuthCheck = {{ Auth::check() ? 'true' : 'false' }};
    window.RedaNombreSitio = @json(siteName());
    @if (request()->routeIs('property.single') && isset($result))
    window.RedaPropiedadEsPropia = @json(Auth::check() && (string) $result->host_id === (string) Auth::id());
    @endif
    window.RedaAlojamiento = @json(__('reda-alojamiento::messages'));
    window.RedaAlojamientoJson = @json(__('reda-alojamiento::es'));
    // Refuerzo para asegurar que sea un objeto
    if (typeof window.RedaAlojamientoJson !== 'object' || window.RedaAlojamientoJson === null) {
        window.RedaAlojamientoJson = {};
    }

    // Datos de huéspedes en sesión para la página de pago
    window.RedaSessionHuespedes = {
        adultos: {{ (int) (Session::get('payment_adultos') ?? (Session::get('reda_payment_data.adultos') ?? (Session::get('payment_number_of_guests') ?? 1))) }},
        ninos: {{ (int) (Session::get('payment_ninos') ?? (Session::get('reda_payment_data.ninos') ?? 0)) }}
    };
</script>

@if (request()->routeIs('gateway.pay') && isOfflineGateway(session('payment_method'))
    && (session('alert-class') === 'alert-danger' || $errors->any()))
    <script>
        (() => {
            const formulario = document.querySelector('#payment-form');
            if (!formulario) return;
            const aviso = document.createElement('div');
            aviso.className = 'alert alert-danger';
            aviso.setAttribute('role', 'alert');
            aviso.textContent = @json(session('alert-class') === 'alert-danger'
                ? __('No se pudo procesar el comprobante. Seleccione el archivo nuevamente o contacte a soporte.')
                : $errors->first());
            formulario.prepend(aviso);
        })();
    </script>
@endif

{{-- 2. Modales de uso general --}}
@include('reda-alojamiento::general.modal_notificaciones')
@include('reda-alojamiento::general.modal_confirmacion')
@include('reda-alojamiento::general.modal_crop')
@include('reda-alojamiento::general.modal_reservar')
@include('reda-alojamiento::general.modal_verificacion_correo')

{{-- 3. Scripts de uso general del plugin --}}
<script src="{{ asset('public/js/reda/general/reda-general-main.min.js') }}?v={{ time() }}"></script>
<script src="{{ asset('public/js/reda/vistas/pago/frontend/pagos.min.js') }}?v={{ time() }}"></script>
<script src="{{ asset('public/js/reda/vistas/frontend/verDetalleReservaModal.min.js') }}?v={{ time() }}"></script>
<script src="{{ asset('public/js/reda/vistas/frontend/busquedaPropiedades.min.js') }}?v={{ time() }}"></script>
<script src="{{ asset('public/js/reda/vistas/frontend/desgloseHuespedes.min.js') }}?v={{ time() }}"></script>
<script src="{{ asset('public/js/reda/vistas/frontend/verificacionCorreo.min.js') }}?v={{ time() }}"></script>

@if(request()->is('users/payout-list', 'users/payout'))
    <script src="{{ asset('public/js/reda/vistas/dashboard/pagosUsuario.min.js') }}?v={{ time() }}"></script>
@endif

@if(request()->is('users/profile'))
    {{-- Campos del perfil que bloquea la verificación de identidad; el servidor los hace cumplir de todos modos --}}
    <script>
        window.RedaDatosIdentidadBloqueados = @json(Auth::check()
            ? app(\Reda\RedaAlojamiento\Services\Kyc\DatosIdentidadKyc::class)->camposBloqueados((int) Auth::id())
            : []);
        // Opciones y valores guardados de «Tipo de documento» y «Número de documento» del perfil
        window.RedaPerfilDocumento = @json(Auth::check()
            ? app(\Reda\RedaAlojamiento\Services\Kyc\DatosIdentidadKyc::class)->datosParaPerfil((int) Auth::id())
            : null);
    </script>
@endif

@if(request()->is('users/profile', 'users/profile/media', 'users/edit-verification', 'users/security'))
    <script src="{{ asset('public/js/reda/vistas/dashboard/perfilUsuario.min.js') }}?v={{ time() }}"></script>
@endif

@if(request()->is('dashboard'))
    <script src="{{ asset('public/js/reda/vistas/dashboard/panelUsuario.min.js') }}?v={{ time() }}"></script>
@endif

@if(request()->is('properties'))
    <script>
        window.RedaIdsAlojamientos = @json($properties->getCollection()->pluck('id')->values());
    </script>
    <script src="{{ asset('public/js/reda/vistas/dashboard/alojamientosUsuario.min.js') }}?v={{ time() }}"></script>
@endif

@if(request()->is('user/favourite'))
    <script src="{{ asset('public/js/reda/vistas/dashboard/favoritosUsuario.min.js') }}?v={{ time() }}"></script>
@endif

@if(request()->is('users/reviews', 'users/reviews_by_you'))
    <script src="{{ asset('public/js/reda/vistas/dashboard/resenasUsuario.min.js') }}?v={{ time() }}"></script>
@endif

@if(request()->is('reda/negocios/mis-calificaciones/qr', 'reda/negocios/mis-calificaciones/listado'))
    <script src="{{ asset('public/js/reda/vistas/experiencia/interfazCalificacionesNegocio.min.js') }}?v={{ time() }}"></script>
@endif

@if(request()->is('property/create', 'listing/*/basics', 'listing/*/description', 'listing/*/details', 'listing/*/location', 'listing/*/amenities', 'listing/*/photos', 'listing/*/pricing', 'listing/*/booking', 'listing/*/calendar'))
    <script src="{{ asset('public/js/reda/vistas/dashboard/publicacionAlojamiento.min.js') }}?v={{ time() }}"></script>
@endif

@if(request()->is('my-bookings'))
    <script src="{{ asset('public/js/reda/vistas/dashboard/reservacionesUsuario.min.js') }}?v={{ time() }}"></script>
@endif

@if(request()->is('trips/active'))
    <script src="{{ asset('public/js/reda/vistas/dashboard/viajesUsuario.min.js') }}?v={{ time() }}"></script>
@endif

{{-- Verificación de identidad (KYC): solo en la pantalla "Verificaciones" del usuario --}}
@if(request()->is('users/edit-verification'))
    <script src="{{ asset('public/js/reda/vistas/frontend/kyc/verificacionIdentidad.min.js') }}?v={{ time() }}"></script>
@endif

@if(Route::currentRouteName() == 'property.single')
    <script src="{{ asset('public/js/reda/vistas/frontend/propiedad_detalle.min.js') }}?v={{ time() }}"></script>
@endif
