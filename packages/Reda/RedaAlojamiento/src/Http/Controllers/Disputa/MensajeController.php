<?php

/**
 * Resumen: Controlador de mensajes asociados a las mediaciones del plugin Reda.
 * Recupera el historial compartido de una disputa y aplica la privacidad por destinatario
 * a los avisos administrativos, sin ocultar los mensajes de grupo; también guarda mensajes
 * enviados por los participantes desde el chat de mediación y registra su origen transaccionalmente.
 * Vincula las solicitudes vigentes con el mensaje privado de su destinatario.
 */

namespace Reda\RedaAlojamiento\Http\Controllers\Disputa;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Messages;
use App\Models\Bookings;
use App\Models\User;
use App\Models\Admin;
use Reda\RedaAlojamiento\Models\Disputa\Disputa;
use Reda\RedaAlojamiento\Models\Disputa\MensajeMetadata;
use Reda\RedaAlojamiento\Models\Disputa\MensajeDeMediacion;
use Reda\RedaAlojamiento\Services\EstadoSolicitudInformacionService;
use Auth;
use Validator;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;

class MensajeController extends Controller
{
    /**
     * Obtiene el historial de una mediación, mostrando los avisos administrativos
     * privados únicamente a su destinatario y conservando los mensajes grupales.
     * Solo los participantes de la reserva pueden consultar el historial; cada destinatario
     * recibe el estado de sus solicitudes vigentes y respuestas propias.
     *
     * @param int|string $booking_id Identificador de la reserva vinculada a la mediación.
     * Filtra las solicitudes por destinatario y adjunta únicamente sus respuestas privadas.
     * @return \Illuminate\Http\JsonResponse
     */
    public function getMessages($booking_id)
    {
        $booking = Bookings::with(['users', 'host'])->find($booking_id);
        if (!$booking) {
            return response()->json([
                'success' => false,
                'mensaje_usuario' => __('Reservación no encontrada')
            ], 404);
        }
        abort_unless(in_array((int) Auth::id(), [(int) $booking->user_id, (int) $booking->host_id], true), 403);

        // Identificamos a los dos usuarios participantes de la mediación actual y la propiedad
        $usuarioA = $booking->user_id;
        $usuarioB = $booking->host_id;
        $propertyId = $booking->property_id;
        $userId = Auth::id();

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
            ->where(fn ($consulta) => EstadoSolicitudInformacionService::filtrarDestinatario($consulta, (int) $userId))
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
            ->where(function ($query) use ($userId) {
                $query->whereNotExists(function ($consulta) {
                    $consulta->select(DB::raw(1))
                        ->from('reda_mensajes_metadata')
                        ->whereColumn('reda_mensajes_metadata.message_id', 'messages.id')
                        ->where('reda_mensajes_metadata.sender_type', 'admin');
                })->orWhereIn('messages.receiver_id', [$userId, 0]);
            })
            ->orderBy('messages.created_at', 'asc') // Orden cronológico total
            ->get();

        // Marcar como leídos los mensajes de esta conversación que no sean del usuario actual
        Messages::where('property_id', $propertyId)
            ->whereIn('booking_id', $sharedBookingIds)
            ->where(fn ($consulta) => EstadoSolicitudInformacionService::filtrarDestinatario($consulta, (int) $userId))
            ->where(function($q) use ($userId) {
                // Mensajes que NO son del usuario actual (considerando metadata)
                $q->where('sender_id', '!=', $userId)
                  ->orWhereExists(function ($query) {
                      $query->select(DB::raw(1))
                            ->from('reda_mensajes_metadata')
                            ->whereColumn('reda_mensajes_metadata.message_id', 'messages.id')
                            ->where('reda_mensajes_metadata.sender_type', 'admin');
                  });
            })
            ->where(function ($query) use ($userId) {
                $query->whereNotExists(function ($consulta) {
                    $consulta->select(DB::raw(1))
                        ->from('reda_mensajes_metadata')
                        ->whereColumn('reda_mensajes_metadata.message_id', 'messages.id')
                        ->where('reda_mensajes_metadata.sender_type', 'admin');
                })->orWhereIn('receiver_id', [$userId, 0]);
            })
            ->where('read', 0)
            ->update(['read' => 1]);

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

        app(EstadoSolicitudInformacionService::class)->adjuntar($messages, (int) $userId);
        $disputa = $disputas->get($booking_id);

        return response()->json([
            'success' => true,
            'message' => __('Mensajes recuperados'),
            'mensaje_usuario' => __('Listado recuperado con éxito'),
            'respuesta' => [
                'messages' => $messages,
                'booking' => $booking,
                'disputa' => $disputa,
                'current_user_id' => Auth::id()
            ],
            'code' => 200
        ], 200);
    }

    /**
     * Guarda y marca transaccionalmente el mensaje exclusivo de mediación del usuario.
     *
     * @param Request $request Datos del mensaje y de la reserva.
     * @return \Illuminate\Http\JsonResponse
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
            Log::error("Error de validación al enviar mensaje frontend: " . print_r($validator->errors()->all(), true));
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
                $mensaje->sender_id = Auth::id();
                $mensaje->message = $request->message;
                $mensaje->type_id = 1;
                $mensaje->read = 0;
                $mensaje->save();
                MensajeDeMediacion::create(['mensaje_id' => $mensaje->id]);
                return $mensaje;
            });

            // Evitar crash en PHP 8.2 por accessors en el modelo original
            $message->makeHidden(['host_user', 'guest_user']);

            Log::info("Mensaje frontend guardado con éxito. ID: " . $message->id);

            return response()->json([
                'success' => true,
                'message' => __('Mensaje enviado'),
                'mensaje_usuario' => __('El mensaje ha sido enviado correctamente'),
                'respuesta' => $message,
                'code' => 200
            ], 200);

        } catch (\Exception $e) {
            Log::error("Excepción al guardar mensaje frontend: " . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
                'mensaje_usuario' => __('Ocurrió un error al procesar el envío del mensaje'),
                'code' => 500
            ], 500);
        }
    }
}
