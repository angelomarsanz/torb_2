<?php
/**
 * Resumen: Controlador para la mensajería enriquecida (Inbox) del plugin Reda.
 * Este controlador gestiona la lógica de la bandeja de entrada unificada, permitiendo
 * visualizar conversaciones entre huéspedes, anfitriones y agentes de mediación.
 * Implementa una historia unificada filtrada por propiedad y contexto compartido,
 * limita los mensajes administrativos privados a su destinatario y maneja el estado
 * de lectura y la virtualización de datos para el frontend. Vincula las solicitudes
 * privadas vigentes con su mensaje y distingue respuestas iniciales de ampliaciones.
 * Permite abrir una reserva autorizada aun sin mensajes anteriores.
 * Los comprobantes de pago no se entregan a los participantes del chat.
 */
namespace Reda\RedaAlojamiento\Http\Controllers\General;

use App\Http\Controllers\Controller;
use App\Models\{Currency, Messages, Bookings};
use App\Models\Admin;
use Reda\RedaAlojamiento\Models\Disputa\Disputa;
use Reda\RedaAlojamiento\Services\EstadoSolicitudInformacionService;
use Auth;
use Illuminate\Http\Request;
use Validator;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;

class RedaInboxController extends Controller
{
    /**
     * Obtiene el conteo de mensajes no leídos para el usuario autenticado.
     * Retorna un JSON con el total, siguiendo la estructura de respuesta de REDA.
     * 
     * @return \Illuminate\Http\JsonResponse
     */
    public function getUnreadCount()
    {
        try {
            $count = reda_get_inbox_unread_count();
            
            $respuesta = [
                'success' => true,
                'message' => 'Conteo de mensajes no leídos recuperado',
                'mensaje_usuario' => '',
                'respuesta' => [
                    'count' => $count
                ],
                'code' => 200
            ];
            
            return response()->json($respuesta, 200);
            
        } catch (\Exception $e) {
            Log::error("Error en getUnreadCount: " . $e->getMessage());
            
            $respuesta = [
                'success' => false,
                'message' => 'Error al obtener mensajes no leídos',
                'mensaje_usuario' => __('Error al obtener mensajes no leídos'),
                'respuesta' => $e->getMessage(),
                'code' => 500
            ];
            
            return response()->json($respuesta, 500);
        }
    }

    /**
     * Muestra la página principal del Inbox con el listado de conversaciones activas.
     * Identifica a los compañeros de chat, agrupa mensajes por propiedad y carga
     * el historial unificado inicial para la conversación seleccionada. Omite del
     * sidebar mensajes sin una reserva relacionada, ya que no se puede abrir su contexto.
     * Una reserva indicada en la URL solo se abre para sus participantes, incluso
     * si todavía no tiene mensajes.
     * Los mensajes administrativos privados solo se incluyen para su destinatario;
     * incorpora el identificador de solicitud en los mensajes correspondientes.
     * los grupales permanecen visibles para ambas partes. Las solicitudes se filtran
     * por destinatario incluso si faltan metadatos; sus respuestas se vinculan por autor.
     * Implementa un ordenamiento por prioridad: las conversaciones con mensajes 
     * no leídos aparecen al inicio de la lista.
     * 
     * @param Request $request
     * @return \Illuminate\View\View
     */
    public function index(Request $request)
    {
        $userId = Auth::id();

        // 1. Identificar todos los bookings donde el usuario participa como huésped o anfitrión
        $involvedBookingIds = Bookings::where('user_id', $userId)
            ->orWhere('host_id', $userId)
            ->pluck('id')
            ->toArray();
        
        // 2. Obtener todos los mensajes:
        // A. Mensajes vinculados a esos bookings (incluye mediaciones donde receiver_id puede ser 0)
        // B. Mensajes sin booking donde el usuario es emisor o receptor (consultas directas)
        $allMessages = Messages::with(['bookings.users', 'bookings.host', 'properties:id,name', 'sender', 'receiver'])
            ->where(fn ($consulta) => EstadoSolicitudInformacionService::filtrarDestinatario($consulta, (int) $userId))
            ->where(function($q) use ($involvedBookingIds, $userId) {
                $q->whereIn('booking_id', $involvedBookingIds)
                  ->orWhere('sender_id', $userId)
                  ->orWhere('receiver_id', $userId);
            })
            ->where(function ($q) use ($userId) {
                $q->whereNotExists(function ($consulta) {
                  $consulta->select(DB::raw(1))
                      ->from('reda_mensajes_metadata')
                      ->whereColumn('reda_mensajes_metadata.message_id', 'messages.id')
                      ->where('reda_mensajes_metadata.sender_type', 'admin');
                })->orWhereIn('receiver_id', [$userId, 0]);
            })
            ->orderBy('id', 'desc')
            ->get();

        // 3. Identificar al "Chat Partner" único (Estrategia de Identidad de Hilo)
        // Agrupamos por los participantes del booking para que directos y mediaciones caigan en el mismo saco
        $allMessages->transform(function ($message) use ($userId) {
            $booking = $message->bookings;
            if ($booking) {
                // El partner es siempre la "otra" persona de la reservación (siempre de la tabla users)
                if ($booking->user_id == $userId) {
                    $message->chat_partner_id = $booking->host_id;
                    $message->chat_partner = $booking->host;
                } else {
                    $message->chat_partner_id = $booking->user_id;
                    $message->chat_partner = $booking->users;
                }
            } else {
                // Fallback para mensajes sin booking (poco probable en este sistema)
                if ($message->sender_id == $userId) {
                    $message->chat_partner_id = $message->receiver_id;
                    $message->chat_partner = $message->receiver;
                } else {
                    $message->chat_partner_id = $message->sender_id;
                    $message->chat_partner = $message->sender;
                }
            }
            return $message;
        });

        // 4. Generar lista del Sidebar: un item por cada compañero de chat real Y PROPIEDAD
        // Los mensajes sin reserva relacionada no pueden abrirse con el flujo actual del Inbox.
        $sidebarMessages = $allMessages->filter(function ($item) {
            return $item->bookings !== null;
        })->unique(function ($item) {
            return $item->property_id . '-' . $item->chat_partner_id;
        })->values();

        // Calcular conteo de no leídos por cada hilo
        $sidebarMessages->transform(function($sideMsg) use ($allMessages, $userId) {
            $sideMsg->unread_count = $allMessages->where('property_id', $sideMsg->property_id)
                ->where('chat_partner_id', $sideMsg->chat_partner_id)
                ->where('sender_id', '!=', $userId)
                ->where('read', 0)
                ->count();
            return $sideMsg;
        });

        // Ordenar: primero los que tienen unread_count > 0, luego por ID desc (más reciente)
        $data['sidebar_messages'] = $sidebarMessages->sort(function($a, $b) {
            if ($a->unread_count > 0 && $b->unread_count == 0) return -1;
            if ($a->unread_count == 0 && $b->unread_count > 0) return 1;
            return $b->id <=> $a->id;
        })->values();

        $data['messages'] = [];
        $data['conversation'] = [];

        $targetBookingId = $request->query('id');
        $targetBooking = null;
        if ($targetBookingId !== null) {
            abort_unless((is_string($targetBookingId) || is_int($targetBookingId))
                && ctype_digit((string) $targetBookingId) && (int) $targetBookingId > 0, 404);
            $targetBooking = Bookings::whereKey($targetBookingId)
                ->where(function ($consulta) use ($userId) {
                    $consulta->where('user_id', $userId)->orWhere('host_id', $userId);
                })
                ->with('users', 'host', 'properties')
                ->firstOrFail();
            abort_unless($targetBooking->users && $targetBooking->host && $targetBooking->properties, 404);
        }

        if (count($data['sidebar_messages']) > 0 || $targetBooking) {
            $selectedPartnerId = null;
            $selectedPropertyId = null;

            if ($targetBooking) {
                $selectedPartnerId = ($targetBooking->user_id == $userId) ? $targetBooking->host_id : $targetBooking->user_id;
                $selectedPropertyId = $targetBooking->property_id;
                $data['booking'] = $targetBooking;
            }

            if (!$selectedPartnerId) {
                $first = $data['sidebar_messages']->first();
                $selectedPartnerId = $first->chat_partner_id;
                $selectedPropertyId = $first->property_id;
                $data['booking'] = $first->bookings->load('users', 'host', 'properties');
                $targetBookingId = $first->booking_id;
            }

            // --- LÓGICA DE PAREJA ESTRICTA, PROPIEDAD Y CONTEXTO COMPARTIDO ---
            $usuarioA = $userId;
            $usuarioB = $selectedPartnerId;
            $propertyId = $selectedPropertyId;

            // Identificar todas las reservaciones/contextos compartidos estrictamente entre estos dos usuarios PARA ESTA PROPIEDAD.
            $sharedBookingIds = Bookings::where('property_id', $propertyId)
                ->where(function($q) use ($usuarioA, $usuarioB) {
                    $q->where(function($q2) use ($usuarioA, $usuarioB) {
                        $q2->where('user_id', $usuarioA)->where('host_id', $usuarioB);
                    })->orWhere(function($q2) use ($usuarioA, $usuarioB) {
                        $q2->where('user_id', $usuarioB)->where('host_id', $usuarioA);
                    });
                })->pluck('id')->toArray();

            // Marcar como leídos los mensajes en este contexto (Carga inicial)
            Messages::where('property_id', $propertyId)
                ->whereIn('booking_id', $sharedBookingIds)
                ->where(fn ($consulta) => EstadoSolicitudInformacionService::filtrarDestinatario($consulta, (int) $userId))
                ->where(function($q) use ($userId) {
                    $q->where('sender_id', '!=', $userId)
                      ->orWhereExists(function ($query) {
                          $query->select(DB::raw(1))
                                ->from('reda_mensajes_metadata')
                                ->whereColumn('reda_mensajes_metadata.message_id', 'messages.id')
                                ->where('reda_mensajes_metadata.sender_type', 'admin');
                      });
                })
                ->where(function ($q) use ($userId) {
                    $q->whereNotExists(function ($consulta) {
                        $consulta->select(DB::raw(1))
                            ->from('reda_mensajes_metadata')
                            ->whereColumn('reda_mensajes_metadata.message_id', 'messages.id')
                            ->where('reda_mensajes_metadata.sender_type', 'admin');
                    })->orWhereIn('receiver_id', [$userId, 0]);
                })
                ->where('read', 0)
                ->update(['read' => 1]);

            // 4. Cargar HISTORIA UNIFICADA FILTRADA POR PROPIEDAD
            $unifiedHistory = Messages::with(['sender', 'receiver'])
                ->leftJoin('reda_mensajes_metadata', 'messages.id', '=', 'reda_mensajes_metadata.message_id')
                ->select('messages.*', 'reda_mensajes_metadata.sender_type')
                ->where('messages.property_id', $propertyId)
                ->where(fn ($consulta) => EstadoSolicitudInformacionService::filtrarDestinatario($consulta, (int) $userId))
                ->where(function($query) use ($usuarioA, $usuarioB, $sharedBookingIds) {
                    // Criterio 1: Intercambios directos
                    $query->where(function($q) use ($usuarioA, $usuarioB) {
                        $q->where(function($q2) use ($usuarioA, $usuarioB) {
                            $q2->where('sender_id', $usuarioA)->where('receiver_id', $usuarioB);
                        })->orWhere(function($q2) use ($usuarioA, $usuarioB) {
                            $q2->where('sender_id', $usuarioB)->where('receiver_id', $usuarioA);
                        });
                    })
                    // Criterio 2: Intervenciones en sus contextos comunes
                    ->orWhereIn('booking_id', $sharedBookingIds);
                })
                ->where(function ($q) use ($userId) {
                    $q->whereNotExists(function ($consulta) {
                        $consulta->select(DB::raw(1))
                            ->from('reda_mensajes_metadata')
                            ->whereColumn('reda_mensajes_metadata.message_id', 'messages.id')
                            ->where('reda_mensajes_metadata.sender_type', 'admin');
                    })->orWhereIn('messages.receiver_id', [$userId, 0]);
                })
                ->orderBy('messages.created_at', 'asc')
                ->get();

            // Identificar IDs de administradores para cargar sus nombres
            $adminIds = $unifiedHistory->where('sender_type', 'admin')->pluck('sender_id')->unique()->toArray();
            $admins = Admin::whereIn('id', $adminIds)->get()->keyBy('id');

            // Cargar disputas y bookings asociados para identificar demandantes
            $disputas = Disputa::whereIn('booking_id', $sharedBookingIds)->get()->keyBy('booking_id');
            $allRelatedBookings = Bookings::whereIn('id', $sharedBookingIds)->get()->keyBy('id');

            // --- VIRTUALIZACIÓN Y PROCESAMIENTO ---
            $unifiedHistory->each(function($msg) use ($targetBookingId, $admins, $disputas, $allRelatedBookings) {
                // Seguridad PHP 8.2
                $msg->makeHidden(['host_user', 'guest_user']);

                if ($msg->sender_type === 'admin') {
                    $admin = $admins->get($msg->sender_id);
                    $msg->custom_sender_name = $admin ? $admin->username : __('Agente');
                    $msg->custom_sender_foto = reda_get_profile_src($admin, 'admin');
                    $msg->sender_role = __('agente');
                } else {
                    $msg->custom_sender_name = $msg->sender ? ($msg->sender->first_name) : __('Usuario');
                    $msg->custom_sender_foto = reda_get_profile_src($msg->sender);
                    
                    // Lógica de Rol y Demandante (Usamos el booking_id original del mensaje)
                    $actualBookingId = $msg->booking_id; 
                    $booking = $allRelatedBookings->get($actualBookingId);
                    $disputa = $disputas->get($actualBookingId);
                    $demandanteLabel = ' - ' . __('demandante');
                    
                    if ($booking && $msg->sender_id == $booking->host_id) {
                        $esDemandante = ($disputa && $disputa->id_usuario_inicial == $msg->sender_id && str_contains(strtolower($disputa->rol_usuario_inicial), 'anfitr'));
                        $msg->sender_role = __('anfitrión') . ($esDemandante ? $demandanteLabel : '');
                    } elseif ($booking && $msg->sender_id == $booking->user_id) {
                        $esDemandante = ($disputa && $disputa->id_usuario_inicial == $msg->sender_id && str_contains(strtolower($disputa->rol_usuario_inicial), 'turist'));
                        $msg->sender_role = __('turista') . ($esDemandante ? $demandanteLabel : '');
                    } else {
                        $msg->sender_role = __('usuario');
                    }
                }

                // Virtualización del booking_id para el frontend (Después de los cálculos)
                $msg->booking_id = (int) $targetBookingId;
            });

            app(EstadoSolicitudInformacionService::class)->adjuntar($unifiedHistory, (int) $userId);
            $data['messages'] = $unifiedHistory;
            $data['conversation'] = $unifiedHistory;
            
            Log::info("REDA Inbox: Historia unificada virtualizada para Partner $selectedPartnerId. Total: " . $unifiedHistory->count());

            // Determinar si esta conversación permite mediación (Solo si no es una consulta inicial)
            $status = isset($data['booking']) ? $data['booking']->status : '';
            $permiteMediacion = (!empty($status) && !in_array($status, ['Expired', 'Cancelled', 'Declined']));
            // Si el status es inválido, igual permitimos si ya existe una disputa activa
            if (!$permiteMediacion && isset($data['booking'])) {
                $permiteMediacion = Disputa::where('booking_id', $data['booking']->id)->exists();
            }
            $data['permite_mediacion'] = $permiteMediacion;

            if (isset($data['booking']) && $data['booking']) {
                $data['symbol'] = Currency::getAll()->firstWhere('code', $data['booking']->currency_code)->symbol ?? '$';
            } else {
                $data['symbol'] = '$';
            }
         }
        
        return view('reda-alojamiento::users.inbox', $data);
    }

    /**
     * Carga el detalle de una conversación específica mediante AJAX.
     * Sanea el historial de mensajes, marca mensajes como leídos y retorna el HTML 
     * renderizado para el Inbox y el panel lateral de reserva. Excluye mensajes privados
     * dirigidos a la contraparte, incluso de las actualizaciones automáticas de lectura.
     * Solo los participantes pueden abrir el contexto y sus solicitudes privadas;
     * conserva los mensajes sin exponer comprobantes de pago.
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function message(Request $request)
    {
        $userId = Auth::id();
        $booking_id = $request->id;
        $targetBooking = Bookings::findOrFail($booking_id);
        abort_unless(in_array((int) $userId, [(int) $targetBooking->user_id, (int) $targetBooking->host_id], true), 403);
        $partnerId = ($targetBooking->user_id == $userId) ? $targetBooking->host_id : $targetBooking->user_id;
        $propertyId = $targetBooking->property_id;

        // --- LÓGICA DE PAREJA ESTRICTA Y PROPIEDAD ---
        $usuarioA = $userId;
        $usuarioB = $partnerId;

        $sharedBookingIds = Bookings::where('property_id', $propertyId)
            ->where(function($q) use ($usuarioA, $usuarioB) {
                $q->where(function($q2) use ($usuarioA, $usuarioB) {
                    $q2->where('user_id', $usuarioA)->where('host_id', $usuarioB);
                })->orWhere(function($q2) use ($usuarioA, $usuarioB) {
                    $q2->where('user_id', $usuarioB)->where('host_id', $usuarioA);
                });
            })->pluck('id')->toArray();

        // 1. Marcar como leídos todos los mensajes recibidos por el usuario actual PARA ESTA PROPIEDAD
        Messages::where('property_id', $propertyId)
            ->whereIn('booking_id', $sharedBookingIds)
            ->where(fn ($consulta) => EstadoSolicitudInformacionService::filtrarDestinatario($consulta, (int) $userId))
            ->where(function($q) use ($userId) {
                $q->where('sender_id', '!=', $userId)
                  ->orWhereExists(function ($query) {
                      $query->select(DB::raw(1))
                            ->from('reda_mensajes_metadata')
                            ->whereColumn('reda_mensajes_metadata.message_id', 'messages.id')
                            ->where('reda_mensajes_metadata.sender_type', 'admin');
                  });
            })
            ->where(function ($q) use ($userId) {
                  $q->whereNotExists(function ($consulta) {
                      $consulta->select(DB::raw(1))
                          ->from('reda_mensajes_metadata')
                          ->whereColumn('reda_mensajes_metadata.message_id', 'messages.id')
                          ->where('reda_mensajes_metadata.sender_type', 'admin');
                  })->orWhereIn('receiver_id', [$userId, 0]);
            })
            ->where('read', 0)
            ->update(['read' => 1]);

        // 2. LÓGICA DE SANEAMIENTO (HEURÍSTICA DE FLUJO):
        $lastMessage = Messages::where('property_id', $propertyId)
            ->whereIn('booking_id', $sharedBookingIds)
            ->where(fn ($consulta) => EstadoSolicitudInformacionService::filtrarDestinatario($consulta, (int) $userId))
            ->where(function ($q) use ($userId) {
                $q->whereNotExists(function ($consulta) {
                    $consulta->select(DB::raw(1))
                        ->from('reda_mensajes_metadata')
                        ->whereColumn('reda_mensajes_metadata.message_id', 'messages.id')
                        ->where('reda_mensajes_metadata.sender_type', 'admin');
                })->orWhereIn('receiver_id', [$userId, 0]);
            })
            ->orderBy('created_at', 'desc')
            ->first();

        if ($lastMessage) {
            Messages::where('property_id', $propertyId)
                ->whereIn('booking_id', $sharedBookingIds)
                ->where(fn ($consulta) => EstadoSolicitudInformacionService::filtrarDestinatario($consulta, (int) $userId))
                ->where(function ($q) use ($userId) {
                    $q->whereNotExists(function ($consulta) {
                        $consulta->select(DB::raw(1))
                            ->from('reda_mensajes_metadata')
                            ->whereColumn('reda_mensajes_metadata.message_id', 'messages.id')
                            ->where('reda_mensajes_metadata.sender_type', 'admin');
                    })->orWhereIn('receiver_id', [$userId, 0]);
                })
                ->where('created_at', '<', $lastMessage->created_at)
                ->where('sender_id', '!=', $lastMessage->sender_id)
                ->where('read', 0)
                ->update(['read' => 1]);
        }

        // Cargar HISTORIA UNIFICADA FILTRADA POR PROPIEDAD
        $unifiedHistory = Messages::with(['sender', 'receiver'])
            ->leftJoin('reda_mensajes_metadata', 'messages.id', '=', 'reda_mensajes_metadata.message_id')
            ->select('messages.*', 'reda_mensajes_metadata.sender_type')
            ->where('messages.property_id', $propertyId)
            ->where(fn ($consulta) => EstadoSolicitudInformacionService::filtrarDestinatario($consulta, (int) $userId))
            ->where(function($query) use ($usuarioA, $usuarioB, $sharedBookingIds) {
                $query->where(function($q) use ($usuarioA, $usuarioB) {
                    $q->where(function($q2) use ($usuarioA, $usuarioB) {
                        $q2->where('sender_id', $usuarioA)->where('receiver_id', $usuarioB);
                    })->orWhere(function($q2) use ($usuarioA, $usuarioB) {
                        $q2->where('sender_id', $usuarioB)->where('receiver_id', $usuarioA);
                    });
                })
                ->orWhereIn('booking_id', $sharedBookingIds);
            })
            ->where(function ($q) use ($userId) {
                $q->whereNotExists(function ($consulta) {
                    $consulta->select(DB::raw(1))
                        ->from('reda_mensajes_metadata')
                        ->whereColumn('reda_mensajes_metadata.message_id', 'messages.id')
                        ->where('reda_mensajes_metadata.sender_type', 'admin');
                })->orWhereIn('messages.receiver_id', [$userId, 0]);
            })
            ->orderBy('messages.created_at', 'asc')
            ->get();

        // Identificar administradores
        $adminIds = $unifiedHistory->where('sender_type', 'admin')->pluck('sender_id')->unique()->toArray();
        $admins = Admin::whereIn('id', $adminIds)->get()->keyBy('id');

        // Cargar disputas y bookings asociados
        $disputas = Disputa::whereIn('booking_id', $sharedBookingIds)->get()->keyBy('booking_id');
        $allRelatedBookings = Bookings::whereIn('id', $sharedBookingIds)->get()->keyBy('id');

        // --- VIRTUALIZACIÓN ---
        $unifiedHistory->each(function($msg) use ($booking_id, $admins, $disputas, $allRelatedBookings) {
            // Seguridad PHP 8.2
            $msg->makeHidden(['host_user', 'guest_user']);

            if ($msg->sender_type === 'admin') {
                $admin = $admins->get($msg->sender_id);
                $msg->custom_sender_name = $admin ? $admin->username : __('Agente');
                $msg->custom_sender_foto = reda_get_profile_src($admin, 'admin');
                $msg->sender_role = __('agente');
            } else {
                $msg->custom_sender_name = $msg->sender ? ($msg->sender->first_name) : __('Usuario');
                $msg->custom_sender_foto = reda_get_profile_src($msg->sender);

                // Lógica de Rol y Demandante
                $actualBookingId = $msg->booking_id;
                $booking = $allRelatedBookings->get($actualBookingId);
                $disputa = $disputas->get($actualBookingId);
                $demandanteLabel = ' - ' . __('demandante');
                
                if ($booking && $msg->sender_id == $booking->host_id) {
                    $esDemandante = ($disputa && $disputa->id_usuario_inicial == $msg->sender_id && str_contains(strtolower($disputa->rol_usuario_inicial), 'anfitr'));
                    $msg->sender_role = __('anfitrión') . ($esDemandante ? $demandanteLabel : '');
                } elseif ($booking && $msg->sender_id == $booking->user_id) {
                    $esDemandante = ($disputa && $disputa->id_usuario_inicial == $msg->sender_id && str_contains(strtolower($disputa->rol_usuario_inicial), 'turist'));
                    $msg->sender_role = __('turista') . ($esDemandante ? $demandanteLabel : '');
                } else {
                    $msg->sender_role = __('usuario');
                }
            }

            // Virtualización del booking_id
            $msg->booking_id = (int) $booking_id;
        });

        app(EstadoSolicitudInformacionService::class)->adjuntar($unifiedHistory, (int) $userId);
        $data['messages'] = $unifiedHistory;
        $data['conversation'] = $unifiedHistory;
        $data['booking'] = $targetBooking->load('host', 'users', 'properties');
        $data['symbol'] = Currency::getAll()->firstWhere('code', $data['booking']->currency_code)->symbol ?? '$';

        // Determinar si esta conversación permite mediación
        $status = $targetBooking->status;
        $permiteMediacion = (!empty($status) && !in_array($status, ['Expired', 'Cancelled', 'Declined']));
        if (!$permiteMediacion) {
            $permiteMediacion = Disputa::where('booking_id', $booking_id)->exists();
        }

        return response()->json([
             'success' => true,
             'message' => __('Detalle del mensaje cargado'),
             'mensaje_usuario' => __('Cargado con éxito'),
             'respuesta' => [
                 "inbox" => view('reda-alojamiento::users.messages', $data)->render(), 
                 "booking" => view('users.booking', $data)->render(),
                 "permite_mediacion" => $permiteMediacion
             ],
             'code' => 200
        ], 200);
    }

    /**
     * Procesa el envío de una respuesta unificada a través de la ruta AJAX del plugin Reda.
     * Crea el registro del mensaje, marca los mensajes previos del mismo hilo como leídos
     * y maneja la seguridad para PHP 8.2.
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function messageReply(Request $request)
    {
        $rules = array('msg' => 'required|string');
        $validator = Validator::make($request->all(), $rules);

        if (!$validator->fails()) {
            try {
                $message = new Messages;
                $message->property_id = $request->property_id;
                $message->booking_id = $request->booking_id;
                $message->receiver_id = $request->receiver_id;
                $message->sender_id = Auth::id();
                $message->message = $request->msg;
                $message->type_id = 1;
                $message->save();

                // Seguridad PHP 8.2
                $message->makeHidden(['host_user', 'guest_user']);

                Messages::where('booking_id', $request->booking_id)
                       ->where('receiver_id', Auth::id())
                       ->update(['read' => 1]);
                       
                return response()->json([
                    'success' => true,
                    'message' => __('Respuesta enviada'),
                    'mensaje_usuario' => __('Mensaje enviado con éxito'),
                    'respuesta' => 1,
                    'code' => 200
                ], 200);
            } catch (\Exception $e) {
                Log::error("REDA Inbox Error: " . $e->getMessage());
                return response()->json([
                    'success' => false,
                    'message' => $e->getMessage(),
                    'mensaje_usuario' => __('Error al enviar mensaje'),
                    'respuesta' => 0,
                    'code' => 500
                ], 500);
            }
        }
        return response()->json([
            'success' => false,
            'message' => __('Error de validación'),
            'mensaje_usuario' => __('El mensaje es obligatorio'),
            'respuesta' => 0,
            'code' => 422
        ], 422);
    }
}
