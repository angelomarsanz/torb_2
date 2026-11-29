{{-- 
    Resumen: Vista de administración para el listado y gestión de mediaciones (Disputas).
    Esta interfaz permite a los administradores visualizar todos los casos de mediación,
    filtrarlos por estado, realizar seguimiento del progreso mediante una línea de tiempo
    y acceder a los chats con respuestas rápidas editables entre las partes involucradas.
--}}
@extends('admin.template')

@section('main')
<div class="content-wrapper">
	<section class="content-header">
		<h1>{{ __('Mediaciones') }}</h1>
		@include('admin.common.breadcrumb')
	</section>

	<section class="content">
        {{-- Contenedor principal de la vista de Disputas (Dashboard style) --}}
        <div id="index_disputas_admin" class="mt-2 reda-admin-disputas">
            <div class="row">
                {{-- Columna Central: Pestañas y Listado --}}
                <div class="col-md-8">
                    <div id="disputas-tabs-header" class="mb-4">
                        {{-- Se inyecta vía JS --}}
                    </div>
                    <div id="disputas-list-container">
                        {{-- Se inyecta vía JS --}}
                    </div>

                    {{-- Contenedor para la paginación --}}
                    <div id="disputas-pagination-container" class="mt-4 mb-5 d-flex justify-content-center">
                        {{-- Se inyecta vía JS --}}
                    </div>
                </div>

                {{-- Columna Lateral: Información Extra --}}
                <div class="col-md-4 d-none d-md-block" id="disputas-info-lateral">
                    {{-- Bloque 1: Información Principal (Estatus, ID, Motivo) - SIN MARCO --}}
                    <div class="mb-4 d-none" id="disputas-cabecera-lateral">
                        <div id="disputas-header-content" class="px-2">
                            {{-- Inyectado vía JS: Estatus, ID y Motivo --}}
                        </div>
                    </div>

                    {{-- Bloque 2: Estado del Trámite (Cronograma) --}}
                    <div class="card border rounded-3 p-3 shadow-sm bg-light mb-4">
                        <div class="position-relative px-4">
                            <div id="timeline-prev" class="timeline-nav-btn timeline-nav-left">
                                <i class="fas fa-chevron-left"></i>
                            </div>
                            
                            <div id="reda-timeline-container" class="reda-timeline-carousel">
                                {{-- Se inyecta vía JS --}}
                                <p class="text-center text-muted small w-100">{{ __('Selecciona una mediación para ver su progreso.') }}</p>
                            </div>

                            <div id="timeline-next" class="timeline-nav-btn timeline-nav-right">
                                <i class="fas fa-chevron-right"></i>
                            </div>
                        </div>
                    </div>

                    {{-- Bloque: Información de la Reservación --}}
                    <div class="card border rounded-3 p-3 shadow-sm bg-white mb-4 d-none" id="disputas-reservacion-sidebar">
                        <h6 class="fw-600 mb-3 text-14 border-bottom pb-2">{{ __('Reservación') }}</h6>
                        <div id="disputas-reservacion-content">
                            {{-- Se inyecta vía JS --}}
                        </div>
                    </div>

                    {{-- Bloque 3: Detalle Colapsable --}}
                    <div class="card border rounded-3 p-3 shadow-sm bg-white mb-4">
                        <h6 class="fw-600 mb-3 text-14 border-bottom pb-2">{{ __('Detalle') }}</h6>
                        <div id="disputas-info-extra-content">
                            <p class="text-14 text-muted">{{ __('Aquí aparecerá información relevante sobre el estado general de las mediaciones.') }}</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
	</section>
</div>

{{-- Modal de Mensajes de Mediación --}}
<div class="modal fade" id="modal-mensajes-mediacion-reda" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content reda-modal-custom-content">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-700 text-18" id="modal-mensajes-titulo">{{ __('Mensajes de la Mediación') }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body pt-2">
                <div class="container-inbox-admin p-0">
                    <div class="message-wrap-admin" id="reda-mensajes-container">
                        {{-- Mensajes inyectados vía JS --}}
                        <div class="text-center py-5">
                            <div class="spinner-border text-success" role="status"></div>
                        </div>
                    </div>
                    
                    <div class="message-footer-admin mt-3 border-top pt-3">
                        <label class="form-label" for="reda-respuestas-rapidas">{{ __('Respuestas rápidas') }}</label>
                        <select class="form-select mb-2" id="reda-respuestas-rapidas" disabled>
                            <option value="">{{ __('Seleccione una respuesta rápida') }}</option>
                        </select>
                        <div class="row g-2 align-items-center">
                            <div class="col">
                                <textarea class="form-control cht_msg_admin" id="input-mensaje-admin" rows="2" placeholder="{{ __('Escribe un mensaje...') }}" aria-label="{{ __('Escribe un mensaje...') }}"></textarea>
                            </div>
                            <div class="col-auto">
                                <button class="btn btn-success rounded-circle send-btn-admin p-2" type="button" id="btn-enviar-mensaje-admin" title="{{ __('Enviar mensaje') }}">
                                    <i class="fa fa-paper-plane px-1" aria-hidden="true"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Modal Media Viewer (Imágenes y PDFs) --}}
<div class="modal fade reda-media-viewer" id="modal-media-viewer-reda" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered" style="max-width: 95%;">
        <div class="modal-content bg-dark text-white border border-secondary shadow-lg">
            <div class="modal-header border-bottom border-secondary py-3 px-4 d-flex align-items-center justify-content-between" style="min-height: 70px;">
                <h5 class="modal-title text-white text-16 fw-700 text-truncate me-3" id="media-viewer-title"></h5>
                <button type="button" class="btn-close btn-close-white m-0" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-0 position-relative bg-black-viewer" style="height: 85vh; overflow: hidden;">
                
                <!-- Zoom Controls (Solo para escritorio) -->
                <div class="zoom-controls position-absolute d-none d-md-flex" style="bottom: 25px; right: 25px; z-index: 1060; gap: 10px;">
                    <button class="btn btn-dark border-secondary rounded-circle btn-zoom-out" title="{{ __('Reducir') }}"><i class="fas fa-search-minus"></i></button>
                    <button class="btn btn-dark border-secondary rounded-circle btn-zoom-reset" title="{{ __('Restablecer') }}"><i class="fas fa-undo"></i></button>
                    <button class="btn btn-dark border-secondary rounded-circle btn-zoom-in" title="{{ __('Ampliar') }}"><i class="fas fa-search-plus"></i></button>
                </div>

                <!-- Media Content Wrapper -->
                <div id="media-content-container" class="w-100 h-100 d-flex align-items-center justify-content-center" style="-webkit-overflow-scrolling: touch;">
                    {{-- Inyectado vía JS --}}
                </div>
            </div>
        </div>
    </div>
</div>

<style>
    .bg-black-viewer { background-color: #0b0b0b; }
    
    #media-viewer-img { 
        will-change: transform;
        transform-origin: center center;
        max-width: 90%;
        max-height: 90%;
        object-fit: contain;
    }

    /* Estilo para iframe de PDF */
    #media-content-container iframe {
        width: 100%;
        height: 100%;
        background-color: #fff;
        border: none;
        display: block;
    }
    
    .zoom-controls button { width: 45px; height: 45px; display: flex; align-items: center; justify-content: center; background: rgba(0,0,0,0.7); border: 1px solid rgba(255,255,255,0.2); }
    .zoom-controls button:hover { background: rgba(0,0,0,0.9); border-color: #fff; }
    
    .reda-media-viewer .modal-content { 
        border-radius: 15px !important; 
        overflow: hidden; 
        border: 1px solid rgba(255,255,255,0.2) !important; 
    }

    /* Mejora para la cabecera del visor */
    .reda-media-viewer .modal-header {
        background-color: #1a1a1a;
        border-bottom: 1px solid rgba(255,255,255,0.15) !important;
    }

    .reda-modal-custom-content { 
        border-radius: 12px !important; 
        overflow: hidden; 
    }

    @media (max-width: 767px) {
        .reda-media-viewer .modal-dialog { margin: 10px; max-width: calc(100% - 20px); }
        .reda-media-viewer .modal-content { border-radius: 12px !important; border: 1px solid rgba(255,255,255,0.3) !important; }
        #media-content-container { height: 80vh; }
        .zoom-controls { display: none !important; }
        /* Evitar truncamiento en móvil */
        .reda-media-viewer .modal-header { padding: 1rem !important; min-height: 60px; display: flex !important; align-items: center !important; }
    }
</style>
@stop

@section('validate_script')
    <script>
        window.RedaAlojamiento = @json(__('reda-alojamiento::messages'));
        window.RedaAlojamientoJson = @json(__('reda-alojamiento::es'));
        window.RedaTrans = @json(__('reda-alojamiento::messages'));
        @php
            $adminId = Auth::guard('admin')->id();
            $adminRoleId = null;
            $isFullAdmin = false;
            if ($adminId) {
                $rolData = \DB::table('role_admin')->where('admin_id', $adminId)->first();
                $adminRoleId = $rolData ? (int) $rolData->role_id : null;
                $isFullAdmin = ($adminRoleId === 1);
            }
        @endphp
        window.RedaAdminAccess = {
            isFullAdmin: @json($isFullAdmin),
            roleId: @json($adminRoleId),
            adminId: @json($adminId)
        };
    </script>
    <script type="text/javascript" src="{{ asset('public/js/reda/admin/vistas/disputa/indexDisputas.min.js') }}?v={{ time() }}"></script>
@endsection
