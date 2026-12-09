<?php

/** Administra los chats, las respuestas rápidas personalizadas y las solicitudes privadas de mediación. */

namespace Reda\RedaAlojamiento\Http\Controllers\Admin\Disputa;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Messages;
use App\Models\Bookings;
use App\Models\User;
use App\Models\Admin;
use Reda\RedaAlojamiento\Models\Disputa\Disputa;
use Reda\RedaAlojamiento\Models\Disputa\MensajeMetadata;
use Reda\RedaAlojamiento\Models\Disputa\MensajeDeMediacion;
use Reda\RedaAlojamiento\Services\PlantillasTextoService;
use Reda\RedaAlojamiento\Services\EstadoSolicitudInformacionService;
use Auth;
use Validator;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;

class MensajeController extends Controller
{
    /**
     * Obtiene mensajes y contenido privado de la mediación autorizada sin marcar avisos privados.
     */
    public function getMessages($booking_id, PlantillasTextoService $servicio)
    {
        $booking = Bookings::with(['users', 'host'])->find($booking_id);
        if (!$booking) {
            return response()->json([
                'success' => false,
                'mensaje_usuario' => __('Reservación no encontrada')
            ], 404);
        }
        $adminId = Auth::guard('admin')->id();
        $roles = DB::table('role_admin')->where('admin_id', $adminId)->whereIn('role_id', [1, 2])->pluck('role_id');
        $disputaActual = Disputa::where('booking_id', $booking_id)->firstOrFail();
        abort_unless($roles->isNotEmpty() && ($roles->contains(1)
            || !$disputaActual->id_usuario_agente_asignado || (int) $disputaActual->id_usuario_agente_asignado === (int) $adminId), 403);

        // Identificamos a los dos usuarios participantes de la mediación actual y la propiedad
        $usuarioA = $booking->user_id;
        $usuarioB = $booking->host_id;
        $propertyId = $booking->property_id;

        // 1. Identificar todas las reservaciones/contextos compartidos estrictamente entre estos dos usuarios PARA ESTA PROPIEDAD.
        $sharedBookingIds = Bookings::where('property_id', $propertyId)
            ->where(function($q) use ($usuarioA, $usuarioB) {
                $q->where(function($q2) use ($usuarioA, $usuarioB) {
                    $q2->where('user_id', $usuarioA)->where('host_id', $usuarioB);
                })->orWhere(function($q2) use ($usuarioA, $usuarioB) {
                    $q2->where('user_id', $usuarioB)->where('host_id', $usuarioA);
                });
            })->pluck('id')->toArray();

        // 2. Consultar mensajes bajo criterios estrictos de "Pareja Compartida" y PROPIEDAD
        $messages = Messages::with(['sender', 'receiver'])
            ->leftJoin('reda_mensajes_metadata', 'messages.id', '=', 'reda_mensajes_metadata.message_id')
            ->select('messages.*', 'reda_mensajes_metadata.sender_type')
            ->where('messages.property_id', $propertyId)
            ->where(function($query) use ($usuarioA, $usuarioB, $sharedBookingIds) {
                
                // CRITERIO A: Intercambios directos entre estos dos usuarios (Consultas o Reservas)
                $query->where(function($q) use ($usuarioA, $usuarioB) {
                    $q->where(function($q2) use ($usuarioA, $usuarioB) {
                        $q2->where('sender_id', $usuarioA)->where('receiver_id', $usuarioB);
                    })->orWhere(function($q2) use ($usuarioA, $usuarioB) {
                        $q2->where('sender_id', $usuarioB)->where('receiver_id', $usuarioA);
                    });
                })
                
                // CRITERIO B: Intervenciones de Administradores (Agentes) en contextos comunes
                ->orWhereIn('booking_id', $sharedBookingIds);
            })
            ->where(function ($query) use ($disputaActual) {
                $query->whereNotExists(function ($subconsulta) {
                    $subconsulta->select(DB::raw(1))->from('destinatarios_informacion_mediacion')
                        ->whereColumn('destinatarios_informacion_mediacion.mensaje_id', 'messages.id');
                })->orWhereExists(function ($subconsulta) use ($disputaActual) {
                    $subconsulta->select(DB::raw(1))->from('destinatarios_informacion_mediacion as destinatarios')
                        ->join('solicitudes_informacion_mediacion as solicitudes', 'solicitudes.id', '=', 'destinatarios.solicitud_id')
                        ->whereColumn('destinatarios.mensaje_id', 'messages.id')
                        ->where('solicitudes.disputa_id', $disputaActual->id);
                });
            })
            ->orderBy('messages.created_at', 'asc') // Orden cronológico total
            ->get();

        // 1. Marcar como leídos los mensajes de esta conversación que no sean del admin actual PARA ESTA PROPIEDAD
        $adminId = Auth::guard('admin')->id();
        Messages::where('property_id', $propertyId)
            ->whereIn('booking_id', $sharedBookingIds)
            ->whereNotExists(function ($query) {
                $query->select(DB::raw(1))->from('destinatarios_informacion_mediacion')
                    ->whereColumn('destinatarios_informacion_mediacion.mensaje_id', 'messages.id');
            })
            ->where(function($q) use ($adminId) {
                // Mensajes que NO son del admin actual (considerando metadata)
                $q->whereNotExists(function ($query) {
                      $query->select(DB::raw(1))
                            ->from('reda_mensajes_metadata')
                            ->whereColumn('reda_mensajes_metadata.message_id', 'messages.id')
                            ->where('reda_mensajes_metadata.sender_type', 'admin');
                  })
                  ->orWhere('sender_id', '!=', $adminId);
            })
            ->where('read', 0)
            ->update(['read' => 1]);

        // 2. LÓGICA DE SANEAMIENTO (HEURÍSTICA DE FLUJO):
        $lastMessage = Messages::where('property_id', $propertyId)
            ->whereIn('booking_id', $sharedBookingIds)
            ->whereNotExists(function ($query) {
                $query->select(DB::raw(1))->from('destinatarios_informacion_mediacion')
                    ->whereColumn('destinatarios_informacion_mediacion.mensaje_id', 'messages.id');
            })
            ->orderBy('created_at', 'desc')
            ->first();
        if ($lastMessage) {
            // Saneamos: si hay un mensaje posterior, todo lo anterior de otros autores se marca como leído.
            Messages::where('property_id', $propertyId)
                ->whereIn('booking_id', $sharedBookingIds)
                ->whereNotExists(function ($query) {
                    $query->select(DB::raw(1))->from('destinatarios_informacion_mediacion')
                        ->whereColumn('destinatarios_informacion_mediacion.mensaje_id', 'messages.id');
                })
                ->where('created_at', '<', $lastMessage->created_at)
                ->where('sender_id', '!=', $lastMessage->sender_id)
                ->where('read', 0)
                ->update(['read' => 1]);
        }

        // Identificar IDs de administradores para cargar sus nombres
        $adminIds = $messages->where('sender_type', 'admin')->pluck('sender_id')->unique()->toArray();
        $admins = Admin::whereIn('id', $adminIds)->get()->keyBy('id');

        // Cargar todas las disputas y bookings relacionados para identificar demandantes correctamente por mensaje
        $disputas = Disputa::whereIn('booking_id', $sharedBookingIds)->get()->keyBy('booking_id');
        $allRelatedBookings = Bookings::whereIn('id', $sharedBookingIds)->get()->keyBy('id');

        foreach ($messages as $message) {
            $message->created_at_humans = $message->created_at->diffForHumans();

            // IMPORTANTE: Evitar crash en PHP 8.2 por accessors en el modelo original Messages.php
            $message->makeHidden(['host_user', 'guest_user']);

            if ($message->sender_type === 'admin') {
                $admin = $admins->get($message->sender_id);
                $message->sender_name = $admin ? $admin->username : __('Administrador');
                $message->sender_foto = reda_get_profile_src($admin, 'admin');
                $message->sender_role = __('agente');
            } else {
                $message->sender_name = $message->sender ? ($message->sender->first_name . ' ' . $message->sender->last_name) : __('Sistema');
                $message->sender_foto = reda_get_profile_src($message->sender);
                
                // Lógica de Rol y Demandante basada en el contexto REAL del mensaje (su booking_id original)
                $actualBookingId = $message->booking_id;
                $msgBooking = $allRelatedBookings->get($actualBookingId);
                $msgDisputa = $disputas->get($actualBookingId);
                $demandanteLabel = ' - ' . __('demandante');
                
                if ($msgBooking && $message->sender_id == $msgBooking->host_id) {
                    $esDemandante = ($msgDisputa && $msgDisputa->id_usuario_inicial == $message->sender_id && str_contains(strtolower($msgDisputa->rol_usuario_inicial), 'anfitr'));
                    $message->sender_role = __('anfitrión') . ($esDemandante ? $demandanteLabel : '');
                } elseif ($msgBooking && $message->sender_id == $message->booking_id) {
                    // Fallback o lógica específica
                } elseif ($msgBooking && $message->sender_id == $msgBooking->user_id) {
                    $esDemandante = ($msgDisputa && $msgDisputa->id_usuario_inicial == $message->sender_id && str_contains(strtolower($msgDisputa->rol_usuario_inicial), 'turist'));
                    $message->sender_role = __('turista') . ($esDemandante ? $demandanteLabel : '');
                } else {
                    $message->sender_role = __('usuario');
                }
            }

            // Virtualización de booking_id para que el frontend agrupe todo en una sola conversación (Después de los cálculos)
            $message->booking_id = (int) $booking_id;
        }

        app(EstadoSolicitudInformacionService::class)->adjuntarContenido($messages, null, (int) $disputaActual->id);
        $disputa = $disputas->get($booking_id);
        $plantillas = $servicio->opcionesMediacion($booking);

        return response()->json([
            'success' => true,
            'message' => __('Mensajes recuperados'),
            'mensaje_usuario' => __('Listado recuperado con éxito'),
            'respuesta' => [
                'messages' => $messages,
                'booking' => $booking,
                'disputa' => $disputa,
                'respuestas_rapidas' => $plantillas,
                'current_user_id' => Auth::guard('admin')->id()
            ],
            'code' => 200
        ], 200);
    }

    /**
     * Guarda y marca transaccionalmente el mensaje de mediación del administrador.
     */
    public function store(Request $request)
    {
        $rules = [
            'booking_id'  => 'required|exists:bookings,id',
            'message'     => 'required|string',
            'receiver_id' => 'nullable' 
        ];

        $validator = Validator::make($request->all(), $rules);

        if ($validator->fails()) {
            Log::error("Error de validación al enviar mensaje admin: " . print_r($validator->errors()->all(), true));
            return response()->json([
                'success' => false,
                'message' => __('Error de validación'),
                'mensaje_usuario' => __('El mensaje es obligatorio'),
                'respuesta' => $validator->errors(),
                'code' => 422
            ], 422);
        }

        try {
            $booking = Bookings::findOrFail($request->booking_id);
            
            $message = DB::transaction(function () use ($booking, $request) {
                $mensaje = new Messages;
                $mensaje->property_id = $booking->property_id;
                $mensaje->booking_id = $request->booking_id;
                $mensaje->receiver_id = $request->receiver_id ?? 0;
                $mensaje->sender_id = Auth::guard('admin')->id();
                $mensaje->message = $request->message;
                $mensaje->type_id = 1;
                $mensaje->read = 0;
                $mensaje->save();
                MensajeDeMediacion::create(['mensaje_id' => $mensaje->id]);
                return $mensaje;
            });

            // Evitar crash en PHP 8.2 por accessors en el modelo original Messages.php
            $message->makeHidden(['host_user', 'guest_user']);

            Log::info("Mensaje de administrador guardado con éxito. ID: " . $message->id);

            return response()->json([
                'success' => true,
                'message' => __('Mensaje enviado'),
                'mensaje_usuario' => __('El mensaje ha sido enviado correctamente'),
                'respuesta' => $message,
                'code' => 200
            ], 200);

        } catch (\Exception $e) {
            Log::error("Excepción al guardar mensaje admin: " . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
                'mensaje_usuario' => __('Ocurrió un error al procesar el envío del mensaje'),
                'code' => 500
            ], 500);
        }
    }
}
