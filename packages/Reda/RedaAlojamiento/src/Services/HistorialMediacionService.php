<?php

/** Compone historiales cronológicos administrativos y contribuciones privadas del participante. */
namespace Reda\RedaAlojamiento\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Reda\RedaAlojamiento\Models\Disputa\Disputa;

class HistorialMediacionService
{
    private const POR_PAGINA = 10;

    /** Devuelve diez eventos ordenados de una persona o de la auditoría completa del caso. */
    public function obtener(Disputa $disputa, string $actor, int $pagina): array
    {
        $elementos = [];
        if ($actor === 'soporte') {
            $this->agregarBitacora($disputa, $elementos);
            $this->agregarChat($disputa, 'soporte', $elementos);
            $this->agregarSolicitudes($disputa, null, $elementos);
            $this->agregarRelatoInicial($disputa, null, $elementos);
            $this->agregarArchivosAgente($disputa, $elementos);
            $this->agregarEstadoActual($disputa, $elementos);
        } else {
            $usuarioId = $actor === 'anfitrion'
                ? (int) $disputa->id_usuario_anfitrion
                : (int) $disputa->id_usuario_turista;
            $this->agregarRelatoInicial($disputa, $usuarioId, $elementos);
            $this->agregarChat($disputa, $actor, $elementos);
            $this->agregarSolicitudes($disputa, $usuarioId, $elementos);
        }

        return $this->paginar($disputa, $elementos, $pagina);
    }

    /** Devuelve exclusivamente las contribuciones y archivos del participante autorizado. */
    public function obtenerPropio(Disputa $disputa, int $usuarioId, int $pagina): array
    {
        $elementos = [];
        $actor = $usuarioId === (int) $disputa->id_usuario_anfitrion ? 'anfitrion' : 'huesped';
        $this->agregarRelatoInicial($disputa, $usuarioId, $elementos);
        $this->agregarChat($disputa, $actor, $elementos);
        $this->agregarSolicitudes($disputa, $usuarioId, $elementos, true);

        return $this->paginar($disputa, $elementos, $pagina);
    }

    /** Ordena cronológicamente y pagina los eventos sin exponer claves internas de orden. */
    private function paginar(Disputa $disputa, array $elementos, int $pagina): array
    {
        usort($elementos, static fn (array $a, array $b) => [$a['_orden'], $a['_id']] <=> [$b['_orden'], $b['_id']]);
        $total = count($elementos);
        $ultimaPagina = max(1, (int) ceil($total / self::POR_PAGINA));
        $pagina = min(max(1, $pagina), $ultimaPagina);
        $paginaActual = array_slice($elementos, ($pagina - 1) * self::POR_PAGINA, self::POR_PAGINA);
        foreach ($paginaActual as &$elemento) {
            unset($elemento['_orden'], $elemento['_id']);
        }
        unset($elemento);

        return [
            'elementos' => $paginaActual,
            'pagina' => $pagina,
            'ultima_pagina' => $ultimaPagina,
            'total' => $total,
            'historial_previo_disponible' => DB::table('eventos_mediacion')
                ->where('disputa_id', $disputa->id)->where('accion', 'mediacion_creada')->exists(),
        ];
    }

    /** Agrega las transiciones y acciones administrativas registradas desde que existe la bitácora. */
    private function agregarBitacora(Disputa $disputa, array &$elementos): void
    {
        $eventos = DB::table('eventos_mediacion')->where('disputa_id', $disputa->id)->orderBy('created_at')->orderBy('id')->get();
        $datosEventos = $eventos->mapWithKeys(fn ($evento) => [
            $evento->id => json_decode($evento->datos ?? '{}', true) ?: [],
        ]);
        $idsAdmin = $eventos->where('actor_tipo', 'soporte')->pluck('actor_id')->filter();
        $idsAgentes = collect();
        foreach ($datosEventos as $datos) {
            $asignacion = $datos['id_usuario_agente_asignado'] ?? null;
            if (is_array($asignacion)) {
                $idsAgentes->push($asignacion['anterior'] ?? null, $asignacion['nuevo'] ?? null);
            } elseif (is_numeric($asignacion)) {
                $idsAgentes->push($asignacion);
            }
        }
        $idsAdmin = $idsAdmin->merge($idsAgentes)->filter()->unique();
        $admins = $idsAdmin->isEmpty() ? collect() : DB::table('admin')->whereIn('id', $idsAdmin)->pluck('username', 'id');
        $idsUsuarios = $eventos->where('actor_tipo', 'participante')->pluck('actor_id')->filter()->unique();
        $usuarios = $idsUsuarios->isEmpty() ? collect()
            : DB::table('users')->whereIn('id', $idsUsuarios)->get(['id', 'first_name', 'last_name'])->keyBy('id');
        foreach ($eventos as $evento) {
            $datos = $datosEventos->get($evento->id, []);
            $etiquetas = [
                'mediacion_creada' => __('Mediación creada'),
                'estado_cambiado' => __('Cambio de estado o paso'),
                'asignacion_cambiada' => __('Asignación de soporte'),
                'datos_mediacion_cambiados' => __('Información de mediación actualizada'),
                'correos_reintentados' => __('Reintento de avisos por correo'),
            ];
            $detalle = [];
            foreach ($datos as $campo => $valores) {
                $esCambio = is_array($valores) && (array_key_exists('anterior', $valores) || array_key_exists('nuevo', $valores));
                $anterior = $esCambio ? ($valores['anterior'] ?? null) : null;
                $nuevo = $esCambio ? ($valores['nuevo'] ?? null) : $valores;
                if ($campo === 'id_usuario_agente_asignado') {
                    $nombreAnterior = $admins[$anterior] ?? ($anterior ? __('Agente #:id', ['id' => $anterior]) : __('Sin asignar'));
                    $nombreNuevo = $admins[$nuevo] ?? ($nuevo ? __('Agente #:id', ['id' => $nuevo]) : __('Sin asignar'));
                    $detalle[] = $esCambio
                        ? __('Agente asignado: :anterior → :nuevo', ['anterior' => $nombreAnterior, 'nuevo' => $nombreNuevo])
                        : __('Agente asignado: :nombre', ['nombre' => $nombreNuevo]);
                } elseif (in_array($campo, ['estado', 'paso_actual', 'prioridad'], true)) {
                    $tituloCampo = __(['estado' => 'Estado', 'paso_actual' => 'Paso', 'prioridad' => 'Prioridad'][$campo]);
                    $detalle[] = $esCambio
                        ? __(':campo actualizado: :anterior → :nuevo', ['campo' => $tituloCampo, 'anterior' => $anterior ?: '—', 'nuevo' => $nuevo ?: '—'])
                        : __(':campo inicial: :valor', ['campo' => $tituloCampo, 'valor' => $nuevo ?: '—']);
                } elseif (in_array($campo, ['motivo', 'descripcion'], true)) {
                    $tituloCampo = __($campo === 'motivo' ? 'Motivo' : 'Descripción');
                    if ($esCambio) {
                        $detalle[] = __(':campo anterior: :valor', ['campo' => $tituloCampo, 'valor' => $anterior ?: '—']);
                        $detalle[] = __(':campo actualizado: :valor', ['campo' => $tituloCampo, 'valor' => $nuevo ?: '—']);
                    } elseif ($nuevo) {
                        $detalle[] = __(':campo: :valor', ['campo' => $tituloCampo, 'valor' => $nuevo]);
                    }
                } elseif (str_starts_with($campo, 'documentos_')) {
                    $tituloCampo = match ($campo) {
                        'documentos_turista' => __('Archivos del huésped'),
                        'documentos_anfitrion' => __('Archivos del anfitrión'),
                        default => __('Archivos de soporte'),
                    };
                    if ($esCambio) {
                        $detalle[] = __(':grupo anteriores: :nombres', ['grupo' => $tituloCampo, 'nombres' => $this->nombresAdjuntosAuditoria($anterior)]);
                        $detalle[] = __(':grupo actuales: :nombres', ['grupo' => $tituloCampo, 'nombres' => $this->nombresAdjuntosAuditoria($nuevo)]);
                    } else {
                        $detalle[] = __(':grupo: :nombres', ['grupo' => $tituloCampo, 'nombres' => $this->nombresAdjuntosAuditoria($nuevo)]);
                    }
                }
            }
            $actorId = (int) ($evento->actor_id ?? 0);
            $usuario = $usuarios->get($actorId);
            $nombreUsuario = $usuario ? trim($usuario->first_name . ' ' . $usuario->last_name) : '';
            $actor = match ($evento->actor_tipo) {
                'soporte' => $admins[$actorId] ?? __('Soporte técnico'),
                'participante' => __((int) $disputa->id_usuario_anfitrion === $actorId ? 'Anfitrión' : 'Huésped')
                    . ($nombreUsuario !== '' ? ': ' . $nombreUsuario : ''),
                default => __('Sistema'),
            };
            $this->agregar($elementos, [
                'tipo' => 'accion_soporte',
                'titulo' => $etiquetas[$evento->accion] ?? __('Acción de soporte'),
                'actor' => $actor,
                'fecha' => $this->formatearFecha($evento->created_at),
                'texto' => implode("\n", $detalle),
                'archivos' => [],
            ], $evento->created_at, $evento->id);
        }
    }

    /** Devuelve únicamente nombres de archivos para no mostrar rutas físicas guardadas en la bitácora. */
    private function nombresAdjuntosAuditoria($valor): string
    {
        $rutas = is_array($valor) ? $valor : json_decode((string) $valor, true);
        if (!is_array($rutas)) {
            return '—';
        }
        $nombres = array_map(static fn ($ruta) => is_string($ruta) ? basename($ruta) : '', $rutas);
        $nombres = array_values(array_filter($nombres, static fn ($nombre) => $nombre !== ''));
        return $nombres ? implode(', ', $nombres) : '—';
    }

    /** Incluye solo los mensajes del booking de esta mediación posteriores a su apertura. */
    private function agregarChat(Disputa $disputa, string $actor, array &$elementos): void
    {
        $usuarioIds = [(int) $disputa->id_usuario_turista, (int) $disputa->id_usuario_anfitrion];
        $inicio = $disputa->fecha_apertura ?? $disputa->created_at;
        $mensajes = DB::table('messages as m')
            ->leftJoin('reda_mensajes_metadata as metadata', 'metadata.message_id', '=', 'm.id')
            ->where('m.booking_id', $disputa->booking_id)
            ->whereNull('m.deleted_at')
            ->where('m.created_at', '>=', $inicio)
            ->where(function ($consulta) use ($usuarioIds) {
                $consulta->whereIn('m.sender_id', $usuarioIds)
                    ->orWhereExists(function ($subconsulta) {
                        $subconsulta->selectRaw('1')->from('mensajes_de_mediacion')
                            ->whereColumn('mensajes_de_mediacion.mensaje_id', 'm.id');
                    });
            })
            ->whereNotExists(function ($subconsulta) {
                $subconsulta->selectRaw('1')->from('destinatarios_informacion_mediacion')
                    ->whereColumn('destinatarios_informacion_mediacion.mensaje_id', 'm.id');
            })
            ->select('m.id', 'm.sender_id', 'm.message', 'm.created_at', 'metadata.sender_type')
            ->selectRaw('EXISTS (SELECT 1 FROM mensajes_de_mediacion WHERE mensajes_de_mediacion.mensaje_id = m.id) AS mensaje_soporte')
            ->orderBy('m.created_at')->orderBy('m.id')->get();

        $idsUsuarios = $mensajes->filter(fn ($mensaje) => $mensaje->sender_type !== 'admin')->pluck('sender_id')->unique();
        $idsAdmins = $mensajes->filter(fn ($mensaje) => $mensaje->sender_type === 'admin')->pluck('sender_id')->unique();
        $usuarios = $idsUsuarios->isEmpty() ? collect() : DB::table('users')->whereIn('id', $idsUsuarios)->get(['id', 'first_name', 'last_name'])->keyBy('id');
        $admins = $idsAdmins->isEmpty() ? collect() : DB::table('admin')->whereIn('id', $idsAdmins)->pluck('username', 'id');
        foreach ($mensajes as $mensaje) {
            $esAdmin = $mensaje->sender_type === 'admin'
                || ($mensaje->sender_type !== 'user' && (int) $mensaje->mensaje_soporte === 1);
            $tipoActor = $esAdmin ? 'soporte' : ((int) $mensaje->sender_id === (int) $disputa->id_usuario_anfitrion ? 'anfitrion' : 'huesped');
            if ($actor !== 'soporte' && $tipoActor !== $actor) {
                continue;
            }
            $usuario = $usuarios->get($mensaje->sender_id);
            $nombre = $esAdmin ? ($admins[$mensaje->sender_id] ?? __('Soporte técnico'))
                : trim(($usuario->first_name ?? '') . ' ' . ($usuario->last_name ?? ''));
            $this->agregar($elementos, [
                'tipo' => $esAdmin ? 'mensaje_soporte' : 'mensaje_participante',
                'titulo' => __($esAdmin ? 'Mensaje de soporte técnico' : ($tipoActor === 'anfitrion' ? 'Mensaje del anfitrión' : 'Mensaje del huésped')),
                'actor' => $nombre ?: ($esAdmin ? __('Soporte técnico') : __('Participante')),
                'fecha' => $this->formatearFecha($mensaje->created_at),
                'texto' => $mensaje->message ?? '',
                'archivos' => [],
            ], $mensaje->created_at, $mensaje->id);
        }
    }

    /** Añade solicitudes y respuestas; en modo privado únicamente contribuciones propias. */
    private function agregarSolicitudes(Disputa $disputa, ?int $usuarioFiltro, array &$elementos, bool $soloPropio = false): void
    {
        $solicitudes = DB::table('solicitudes_informacion_mediacion')
            ->where('disputa_id', $disputa->id)->orderBy('created_at')->orderBy('id')->get();
        $usuariosIds = collect();
        foreach ($solicitudes as $solicitud) {
            $destinatarios = DB::table('destinatarios_informacion_mediacion')
                ->where('solicitud_id', $solicitud->id)->pluck('usuario_id')->map(fn ($id) => (int) $id);
            if ($destinatarios->isEmpty()) {
                $destinatarios = collect([(int) $disputa->id_usuario_turista, (int) $disputa->id_usuario_anfitrion]);
            }
            $usuariosIds = $usuariosIds->merge($destinatarios);
        }
        $usuarios = $usuariosIds->unique()->isEmpty() ? collect()
            : DB::table('users')->whereIn('id', $usuariosIds->unique())->get(['id', 'first_name', 'last_name'])->keyBy('id');

        foreach ($solicitudes as $solicitud) {
            $destinatarios = DB::table('destinatarios_informacion_mediacion')
                ->where('solicitud_id', $solicitud->id)->pluck('usuario_id')->map(fn ($id) => (int) $id);
            if ($destinatarios->isEmpty()) {
                $destinatarios = collect([(int) $disputa->id_usuario_turista, (int) $disputa->id_usuario_anfitrion]);
            }
            if (!$soloPropio && ($usuarioFiltro === null || $destinatarios->contains($usuarioFiltro))) {
                $archivosSolicitud = $this->archivosPrivados((int) $solicitud->id, 'solicitud');
                $nombresDestino = $destinatarios->map(fn ($id) => $this->nombreParticipante($id, $disputa, $usuarios))->filter()->values()->all();
                $this->agregar($elementos, [
                    'tipo' => 'solicitud_informacion',
                    'titulo' => __('Solicitud de información adicional'),
                    'actor' => __('Soporte técnico'),
                    'fecha' => $this->formatearFecha($solicitud->created_at),
                    'texto' => $solicitud->solicitud ?? '',
                    'destinatarios' => $nombresDestino,
                    'archivos' => $archivosSolicitud,
                ], $solicitud->created_at, $solicitud->id * 10);
            }

            foreach ($destinatarios as $usuarioId) {
                if ($usuarioFiltro !== null && $usuarioFiltro !== $usuarioId) {
                    continue;
                }
                $actorRespuesta = $usuarioId === (int) $disputa->id_usuario_anfitrion ? 'anfitrion' : 'huesped';
                $respuestas = DB::table('respuestas_informacion_mediacion')
                    ->where('solicitud_id', $solicitud->id)->where('usuario_id', $usuarioId)
                    ->orderBy('created_at')->orderBy('id')->get();
                $cantidadAnterior = 0;
                foreach ($respuestas as $respuesta) {
                    $archivos = DB::table('archivos_informacion_mediacion')
                        ->where('respuesta_id', $respuesta->id)->where('usuario_id', $usuarioId)
                        ->get(['id', 'nombre', 'mime'])->map(fn ($archivo) => $this->enlacePrivado($archivo, $soloPropio))->all();
                    $this->agregar($elementos, [
                        'tipo' => 'respuesta_informacion',
                        'titulo' => __('Respuesta a solicitud de información'),
                        'actor' => $this->nombreParticipante($usuarioId, $disputa, $usuarios),
                        'fecha' => $this->formatearFecha($respuesta->created_at),
                        'texto' => $respuesta->respuesta === null || $respuesta->respuesta === '' ? __('Respuesta enviada sin texto.') : $respuesta->respuesta,
                        'solicitud_id' => (int) $solicitud->id,
                        'actor_tipo' => $actorRespuesta,
                        'archivos' => $archivos,
                    ], $respuesta->created_at, $respuesta->id * 10 + 1);
                }
                $archivosAnteriores = DB::table('archivos_informacion_mediacion')
                    ->where('solicitud_id', $solicitud->id)->where('usuario_id', $usuarioId)
                    ->where('tipo', 'respuesta')->whereNull('respuesta_id')
                    ->orderBy('created_at')->orderBy('id')->get(['id', 'nombre', 'mime', 'created_at']);
                foreach ($archivosAnteriores as $archivo) {
                    $cantidadAnterior++;
                    $this->agregar($elementos, [
                        'tipo' => 'respuesta_informacion',
                        'titulo' => __('Archivo de respuesta anterior'),
                        'actor' => $this->nombreParticipante($usuarioId, $disputa, $usuarios),
                        'fecha' => $this->formatearFecha($archivo->created_at),
                        'texto' => __('Se adjuntó un archivo sin texto de respuesta registrado.'),
                        'solicitud_id' => (int) $solicitud->id,
                        'actor_tipo' => $actorRespuesta,
                        'archivos' => [$this->enlacePrivado($archivo, $soloPropio)],
                    ], $archivo->created_at, $archivo->id * 10 + 2);
                }
                if (!$soloPropio && !$respuestas->count() && !$cantidadAnterior) {
                    $vencida = $solicitud->vence_en && Carbon::parse($solicitud->vence_en)->isPast();
                    $this->agregar($elementos, [
                        'tipo' => $vencida ? 'sin_respuesta' : 'respuesta_pendiente',
                        'titulo' => $vencida ? __('No hubo respuesta') : __('Pendiente de respuesta'),
                        'actor' => $this->nombreParticipante($usuarioId, $disputa, $usuarios),
                        'fecha' => $this->formatearFecha($solicitud->vence_en ?? $solicitud->created_at),
                        'texto' => '',
                        'solicitud_id' => (int) $solicitud->id,
                        'actor_tipo' => $actorRespuesta,
                        'archivos' => [],
                    ], $solicitud->vence_en ?? $solicitud->created_at, $solicitud->id * 10 + 9);
                }
            }
        }
    }

    /** Añade el relato de apertura y los archivos iniciales registrados por cada participante. */
    private function agregarRelatoInicial(Disputa $disputa, ?int $usuarioFiltro, array &$elementos): void
    {
        $iniciador = (int) $disputa->id_usuario_inicial;
        $eventoCreacion = DB::table('eventos_mediacion')->where('disputa_id', $disputa->id)
            ->where('accion', 'mediacion_creada')->orderBy('id')->first();
        $datosApertura = $eventoCreacion ? (json_decode($eventoCreacion->datos ?? '{}', true) ?: []) : [];
        $motivo = array_key_exists('motivo', $datosApertura) ? $datosApertura['motivo'] : $disputa->motivo;
        $descripcion = array_key_exists('descripcion', $datosApertura) ? $datosApertura['descripcion'] : $disputa->descripcion;
        $fechaRelato = $eventoCreacion->created_at ?? $disputa->fecha_apertura ?? $disputa->created_at;
        $participantes = [
            'documentos_turista' => [(int) $disputa->id_usuario_turista, 'huesped', __('Huésped')],
            'documentos_anfitrion' => [(int) $disputa->id_usuario_anfitrion, 'anfitrion', __('Anfitrión')],
        ];
        foreach ($participantes as $columna => [$usuarioId, $rol, $nombre]) {
            if ($usuarioFiltro !== null && $usuarioFiltro !== $usuarioId) {
                continue;
            }
            $archivosApertura = $datosApertura[$columna] ?? [];
            $archivosActuales = $disputa->$columna;
            $archivosApertura = is_array($archivosApertura) ? $archivosApertura : json_decode((string) $archivosApertura, true);
            $archivosActuales = is_array($archivosActuales) ? $archivosActuales : json_decode((string) $archivosActuales, true);
            $archivosGuardados = array_unique(array_merge(
                is_array($archivosApertura) ? $archivosApertura : [],
                is_array($archivosActuales) ? $archivosActuales : []
            ));
            $archivos = $this->adjuntosIniciales($disputa, $columna, $usuarioId, $archivosGuardados);
            $esIniciador = $usuarioId === $iniciador;
            $texto = $esIniciador
                ? trim(($motivo ? $motivo . "\n\n" : '') . ($descripcion ?? ''))
                : '';
            if (!$eventoCreacion && $texto !== '') {
                $texto .= "\n\n" . __('Historial de cambios anteriores no disponible; se muestra el relato actualmente guardado.');
            }
            if ($texto !== '' || ($esIniciador && $archivos)) {
                $this->agregar($elementos, [
                    'tipo' => 'relato_inicial',
                    'titulo' => $eventoCreacion
                        ? __('Argumento inicial de :persona', ['persona' => $nombre])
                        : __('Relato guardado de :persona', ['persona' => $nombre]),
                    'actor' => $nombre, 'actor_tipo' => $rol,
                    'fecha' => $this->formatearFecha($fechaRelato),
                    'texto' => $texto, 'archivos' => $archivos,
                ], $fechaRelato, 0);
            } elseif ($archivos) {
                $this->agregar($elementos, [
                    'tipo' => 'archivos_iniciales', 'titulo' => __('Archivos adjuntos al abrir la mediación'),
                    'actor' => $nombre, 'actor_tipo' => $rol,
                    'fecha' => $this->formatearFecha($fechaRelato),
                    'texto' => '', 'archivos' => $archivos,
                ], $fechaRelato, 1);
            }
        }
    }

    /** Devuelve archivos iniciales cuya ruta corresponde al participante y mediación indicados. */
    private function adjuntosIniciales(Disputa $disputa, string $columna, int $usuarioId, $valor): array
    {
        $archivos = [];
        $rutas = is_array($valor) ? $valor : json_decode((string) $valor, true);
        foreach (is_array($rutas) ? $rutas : [] as $ruta) {
            if (!is_string($ruta) || !$this->rutaAdjuntoInicialValida($ruta, $disputa, $usuarioId, $columna)) {
                continue;
            }
            $archivoPublico = public_path(substr($ruta, strlen('public/')));
            $archivos[] = [
                'nombre' => basename($ruta), 'url' => url(ltrim($ruta, '/')),
                'es_imagen' => is_file($archivoPublico) && str_starts_with((string) mime_content_type($archivoPublico), 'image/'),
            ];
        }
        return $archivos;
    }

    /** Incluye archivos de soporte históricos al momento de apertura, si sus rutas son válidas. */
    private function agregarArchivosAgente(Disputa $disputa, array &$elementos): void
    {
        $rutas = json_decode((string) $disputa->documentos_agente, true);
        $archivos = [];
        foreach (is_array($rutas) ? $rutas : [] as $ruta) {
            if (!is_string($ruta) || !preg_match('#^public/images/disputas/' . (int) $disputa->id . '/documentos_agente/[0-9]+/[A-Za-z0-9_.-]+$#D', $ruta)) {
                continue;
            }
            $archivoPublico = public_path(ltrim($ruta, '/'));
            $archivos[] = [
                'nombre' => basename($ruta), 'url' => url(ltrim($ruta, '/')),
                'es_imagen' => is_file($archivoPublico) && str_starts_with((string) mime_content_type($archivoPublico), 'image/'),
            ];
        }
        if ($archivos) {
            $this->agregar($elementos, [
                'tipo' => 'archivo_soporte',
                'titulo' => __('Archivos de soporte técnico'),
                'actor' => __('Soporte técnico'),
                'fecha' => $this->formatearFecha($disputa->updated_at ?? $disputa->created_at),
                'texto' => __('Fecha de carga exacta no disponible; se muestra la última actualización conocida de la mediación.'),
                'archivos' => $archivos,
            ], $disputa->updated_at ?? $disputa->created_at, 1);
        }
    }

    /** Señala el límite de reconstrucción histórica y el estado actual sin simular transiciones pasadas. */
    private function agregarEstadoActual(Disputa $disputa, array &$elementos): void
    {
        $primerEvento = DB::table('eventos_mediacion')->where('disputa_id', $disputa->id)->min('created_at');
        $hayEventoCreacion = DB::table('eventos_mediacion')->where('disputa_id', $disputa->id)
            ->where('accion', 'mediacion_creada')->exists();
        if (!$hayEventoCreacion) {
            $this->agregar($elementos, [
                'tipo' => 'historial_previo_no_disponible',
                'titulo' => __('Historial anterior no disponible'),
                'actor' => __('Sistema'),
                'fecha' => $this->formatearFecha($primerEvento ?? $disputa->updated_at),
                'texto' => __('Antes de habilitar la bitácora no se registraban las transiciones. El estado actual no permite reconstruir fechas ni pasos anteriores.'),
                'archivos' => [],
            ], $primerEvento ?? $disputa->updated_at, PHP_INT_MAX - 1);
        }
        $this->agregar($elementos, [
            'tipo' => 'estado_actual',
            'titulo' => __('Estado actual'),
            'actor' => __('Sistema'),
            'fecha' => $this->formatearFecha($disputa->updated_at),
            'texto' => trim(($disputa->estado ?? '') . ' — ' . ($disputa->paso_actual ?? ''), ' —'),
            'archivos' => [],
        ], $disputa->updated_at, PHP_INT_MAX);
    }

    /** Convierte los adjuntos privados de una solicitud en enlaces autorizados para soporte. */
    private function archivosPrivados(int $solicitudId, string $tipo): array
    {
        return DB::table('archivos_informacion_mediacion')->where('solicitud_id', $solicitudId)
            ->where('tipo', $tipo)->orderBy('created_at')->orderBy('id')
            ->get(['id', 'nombre', 'mime'])->map(fn ($archivo) => $this->enlacePrivado($archivo))->all();
    }

    /** Construye un enlace privado para el destinatario o para el personal autorizado. */
    private function enlacePrivado(object $archivo, bool $participante = false): array
    {
        return [
            'nombre' => $archivo->nombre,
            'url' => $participante
                ? url('reda/informacion-mediacion/archivo/' . $archivo->id)
                : route('reda.admin.disputas.informacion.archivo', ['id' => $archivo->id]),
            'es_imagen' => str_starts_with((string) ($archivo->mime ?? ''), 'image/'),
        ];
    }

    /** Comprueba que cada documento inicial permanezca dentro de la carpeta de su participante. */
    private function rutaAdjuntoInicialValida(string $ruta, Disputa $disputa, int $usuarioId, string $columna): bool
    {
        $carpeta = $columna === 'documentos_turista' ? 'documentos_turista' : 'documentos_anfitrion';
        return preg_match('#^public/images/disputas/' . (int) $disputa->id . '/' . $carpeta . '/' . $usuarioId . '/[A-Za-z0-9_.-]+$#D', $ruta) === 1;
    }

    /** Resuelve el nombre y rol del destinatario a partir de los participantes guardados. */
    private function nombreParticipante(int $usuarioId, Disputa $disputa, $usuarios): string
    {
        if ($usuarioId === (int) $disputa->id_usuario_anfitrion) {
            $rol = __('Anfitrión');
        } elseif ($usuarioId === (int) $disputa->id_usuario_turista) {
            $rol = __('Huésped');
        } else {
            $rol = __('Participante');
        }
        $usuario = $usuarios->get($usuarioId);
        $nombre = trim(($usuario->first_name ?? '') . ' ' . ($usuario->last_name ?? ''));
        return $nombre ? $rol . ': ' . $nombre : $rol;
    }

    /** Agrega un evento normalizado con una clave estable para ordenar mensajes con la misma hora. */
    private function agregar(array &$elementos, array $datos, $fecha, int $id): void
    {
        $datos['_orden'] = $fecha ? Carbon::parse($fecha)->getTimestamp() : 0;
        $datos['_id'] = $id;
        $elementos[] = $datos;
    }

    /** Convierte fechas persistidas a la zona horaria configurada para presentación. */
    private function formatearFecha($fecha): string
    {
        return $fecha ? Carbon::parse($fecha)->format('d/m/Y H:i') : '';
    }
}
