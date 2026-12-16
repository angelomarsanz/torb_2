<?php

/**
 * RedaBookingController
 * 
 * Controlador para gestionar consultas relacionadas con las reservas 
 * desde el plugin REDA Alojamiento, incluyendo disponibilidad de propiedades propias y detalles autorizados.
 * El detalle de reserva entrega a cada participante el teléfono de su contraparte.
 */

namespace Reda\RedaAlojamiento\Http\Controllers\General;

use App\Http\Controllers\Controller;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use App\Models\Bookings;
use App\Models\Properties;
use App\Models\PropertyDates;
use Auth;
use Illuminate\Support\Facades\Log;

class RedaBookingController extends Controller
{
    /**
     * Obtiene inmuebles propios y reservas válidas del huésped autenticado.
     * Se filtran estrictamente las "Consultas" (sin pago) y las reservas vencidas.
     * 
     * @return \Illuminate\Http\JsonResponse
     */
    public function getActiveBookingPropertyIds()
    {
        try {
            if (!Auth::check()) {
                return response()->json([
                    'success' => true,
                    'message' => 'User not authenticated',
                    'mensaje_usuario' => '',
                    'respuesta' => [
                        'properties' => (object)[],
                        'bookings' => [],
                        'codes' => [],
                        'propiedades_propias' => (object)[]
                    ],
                    'code' => 200
                ], 200);
            }

            $userId = Auth::id();
            $today = date('Y-m-d');
            $propiedadesPropias = Properties::where('host_id', $userId)->pluck('slug', 'id');

            /**
             * Criterios de "Reservación Válida" (Lista Blanca):
             * 1. Dueño: El usuario autenticado.
             * 2. Vigencia: Fecha de fin >= hoy.
             * 3. No cancelada/rechazada/vencida (en DB).
             * 4. PAGO: Debe tener rastro de pago o estar en proceso de aceptación formal.
             */
            $bookings = Bookings::with('properties')
                ->where('user_id', $userId)
                ->where('end_date', '>=', $today)
                ->whereNotIn('status', ['Cancelled', 'Declined', 'Expired'])
                ->where(function($query) {
                    $query->where(function($q) {
                        $q->where('transaction_id', '!=', '')
                          ->where('transaction_id', '!=', ' ')
                          ->whereNotNull('transaction_id');
                    })
                    ->orWhere('payment_method_id', '>', 0)
                    ->orWhereIn('status', ['Accepted', 'Processing', 'processing']);
                })
                ->get();

            $propertyMap = [];
            $validBookingIds = [];
            $validBookingCodes = [];

            foreach ($bookings as $booking) {
                $validBookingIds[] = $booking->id;
                if ($booking->code) $validBookingCodes[] = $booking->code;
                
                if ($booking->properties) {
                    $propertyMap[$booking->property_id] = [
                        'name' => $booking->properties->name,
                        'slug' => $booking->properties->slug
                    ];
                }
            }

            $respuesta = [
                'success' => true,
                'message' => __('Listado de reservaciones válidas obtenido'),
                'mensaje_usuario' => '',
                'respuesta' => [
                    'properties' => (object)$propertyMap,
                    'bookings' => $validBookingIds,
                    'codes' => $validBookingCodes,
                    'propiedades_propias' => (object) $propiedadesPropias->all()
                ],
                'code' => 200
            ];

            return response()->json($respuesta, 200);

        } catch (\Exception $e) {
            Log::error("REDA Booking Error (getActiveIds): " . $e->getMessage());
            $respuesta = [
                'success' => false,
                'message' => $e->getMessage(),
                'mensaje_usuario' => __('Error al verificar reservas activas'),
                'respuesta' => [
                    'properties' => (object)[],
                    'bookings' => [],
                    'codes' => [],
                    'propiedades_propias' => (object)[]
                ],
                'code' => 500
            ];
            return response()->json($respuesta, $respuesta['code']);
        }
    }

    /**
     * Obtiene una reserva autorizada, su estado y el teléfono de la contraparte.
     * 
     * @param Request $solicitud
     * @param int $propertyId
     * @return \Illuminate\Http\JsonResponse
     */
    public function getBookingDetails(Request $solicitud, $propertyId)
    {
        $datos = $solicitud->validate(['reserva_id' => ['nullable', 'integer', 'min:1']]);
        try {
            if (!Auth::check()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthenticated',
                    'mensaje_usuario' => __('Por favor, inicie sesión'),
                    'respuesta' => '',
                    'code' => 401
                ], 401);
            }

            $userId = Auth::id();

            $esAnfitrion = !empty($datos['reserva_id']);
            $consulta = Bookings::with(['properties', 'host', 'users', 'currency'])
                ->where('property_id', $propertyId);
            if ($esAnfitrion) {
                $consulta->where('host_id', $userId)->whereKey($datos['reserva_id']);
            } else {
                $consulta->where('user_id', $userId)->whereNotIn('status', ['Cancelled', 'Declined']);
            }
            $booking = $consulta->orderBy('id', 'desc')->first();

            if (!$booking) {
                return response()->json([
                    'success' => false,
                    'message' => 'Booking not found',
                    'mensaje_usuario' => __('No se encontró una reservación activa para esta propiedad'),
                    'respuesta' => '',
                    'code' => 404
                ], 404);
            }

            $desgloseHuespedes = reda_obtener_desglose_huespedes($booking);
            $contraparte = $esAnfitrion ? $booking->users : $booking->host;
            $telefono = trim((string) ($contraparte?->phone ?? ''));
            $telefonoFormateado = trim((string) ($contraparte?->formatted_phone ?? ''));
            $prefijo = preg_replace('/\D/', '', (string) ($contraparte?->carrier_code ?? ''));
            $digitosFormateados = preg_replace('/\D/', '', $telefonoFormateado);
            if ($digitosFormateados !== '' && ($prefijo === '' || $digitosFormateados !== $prefijo)) {
                $telefono = $telefonoFormateado;
            }

            $respuesta = [
                'success' => true,
                'message' => __('Detalles de reserva obtenidos'),
                'mensaje_usuario' => '',
                'respuesta' => [
                    'propiedad_nombre' => optional($booking->properties)->name,
                    'propiedad_foto' => optional($booking->properties)->cover_photo,
                    'ubicacion' => [
                        'ciudad' => optional($booking->properties?->property_address)->city,
                        'pais' => optional($booking->properties?->property_address?->countries)->name
                    ],
                    'estado' => __($booking->status),
                    'estado_label' => strtolower($booking->status),
                    'fecha_inicio' => date('M d, Y', strtotime($booking->start_date)),
                    'fecha_fin' => date('M d, Y', strtotime($booking->end_date)),
                    'huespedes' => $booking->guest,
                    'adultos' => $desgloseHuespedes['adultos'],
                    'ninos' => $desgloseHuespedes['ninos'],
                    'huespedes_desglose' => $desgloseHuespedes['texto'],
                    'nombre_huesped' => optional($booking->users)->full_name,
                    'telefono_contraparte' => $telefono !== '' ? $telefono : null,
                    'tipo_contraparte' => $esAnfitrion ? 'huesped' : 'anfitrion',
                    'noches' => $booking->total_night,
                    'codigo' => $booking->code,
                    'simbolo_moneda' => optional($booking->currency)->symbol,
                    'total' => $booking->total
                ],
                'code' => 200
            ];

            return response()->json($respuesta, 200);

        } catch (\Exception $e) {
            Log::error("REDA Booking Error (getBookingDetails): " . $e->getMessage());
            $respuesta = [
                'success' => false,
                'message' => $e->getMessage(),
                'mensaje_usuario' => __('Error al obtener detalles de la reserva'),
                'respuesta' => '',
                'code' => 500
            ];
            return response()->json($respuesta, $respuesta['code']);
        }
    }

    /**
     * Consulta la disponibilidad solo cuando la propiedad pertenece al usuario autenticado.
     *
     * @param int $idPropiedad
     * @return \Illuminate\Http\JsonResponse
     */
    public function obtenerDisponibilidadPropia(int $idPropiedad)
    {
        try {
            $propiedad = Properties::where('host_id', Auth::id())->find($idPropiedad);
        } catch (QueryException $error) {
            Log::error('Error al verificar el propietario del alojamiento: ' . $error->getMessage());
            $respuesta = [
                'success' => false,
                'message' => __('Error al consultar las fechas ocupadas'),
                'mensaje_usuario' => __('Error al consultar las fechas ocupadas'),
                'respuesta' => '',
                'code' => 500,
            ];
            return response()->json($respuesta, $respuesta['code']);
        }
        if (!$propiedad) {
            $respuesta = [
                'success' => false,
                'message' => __('Alojamiento no encontrado'),
                'mensaje_usuario' => __('No se pudo encontrar el alojamiento'),
                'respuesta' => '',
                'code' => 404,
            ];
            return response()->json($respuesta, $respuesta['code']);
        }

        return $this->obtenerFechasOcupadas($propiedad->id);
    }

    /**
     * Obtiene noches de reservas activas y fechas no disponibles del calendario del anfitrión.
     * La salida de una reserva no se incluye; cada fecha manual bloquea esa noche completa.
     *
     * @param int $idPropiedad
     * @return \Illuminate\Http\JsonResponse
     */
    public function obtenerFechasOcupadas(int $idPropiedad)
    {
        try {
            $hoy = date('Y-m-d');
            $reservas = Bookings::query()
                ->where('property_id', $idPropiedad)
                ->whereIn('status', ['Accepted', 'Pending', 'Processing', 'processing'])
                ->where('end_date', '>', $hoy)
                ->orderBy('start_date')
                ->get(['start_date', 'end_date']);

            $rangosOcupados = $reservas
                ->map(function ($reserva) {
                    return [
                        'from' => date('Y-m-d', strtotime($reserva->start_date)),
                        'to' => \Carbon\Carbon::parse($reserva->end_date)->subDay()->toDateString()
                    ];
                })
                ->filter(function ($rango) {
                    return $rango['from'] <= $rango['to'];
                })
                ->values();

            $fechasBloqueadas = PropertyDates::query()
                ->where('property_id', $idPropiedad)
                ->where('status', 'Not available')
                ->whereDate('date', '>=', $hoy)
                ->orderBy('date')
                ->pluck('date')
                ->map(fn ($fecha) => ['from' => $fecha, 'to' => $fecha]);

            $rangosOcupados = $rangosOcupados->concat($fechasBloqueadas)
                ->unique(fn ($rango) => $rango['from'] . '/' . $rango['to'])
                ->values()
                ->all();

            $respuesta = [
                'success' => true,
                'message' => __('Fechas ocupadas obtenidas'),
                'mensaje_usuario' => '',
                'respuesta' => $rangosOcupados,
                'code' => 200
            ];

            return response()->json($respuesta, $respuesta['code']);
        } catch (\Exception $e) {
            Log::error("REDA Booking Error (obtenerFechasOcupadas): " . $e->getMessage());
            $respuesta = [
                'success' => false,
                'message' => $e->getMessage(),
                'mensaje_usuario' => __('Error al consultar las fechas ocupadas'),
                'respuesta' => '',
                'code' => 500
            ];

            return response()->json($respuesta, $respuesta['code']);
        }
    }

    /**
     * Obtiene el desglose detallado de huéspedes (Adultos y Niños) para una reservación
     * identificada por su ID o su código alfanumérico.
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function getHuespedesInfo(Request $request)
    {
        try {
            $booking = null;

            if ($request->filled('booking_id')) {
                $booking = Bookings::with('booking_details')->find($request->booking_id);
            } elseif ($request->filled('code')) {
                $booking = Bookings::with('booking_details')->where('code', $request->code)->first();
            }

            if (!$booking) {
                return response()->json([
                    'success' => false,
                    'message' => 'Reserva no encontrada',
                    'mensaje_usuario' => __('Reserva no encontrada'),
                    'respuesta' => '',
                    'code' => 404
                ], 404);
            }

            $desglose = reda_obtener_desglose_huespedes($booking);

            $respuesta = [
                'success' => true,
                'message' => __('Desglose de huéspedes obtenido con éxito'),
                'mensaje_usuario' => '',
                'respuesta' => [
                    'id' => $booking->id,
                    'codigo' => $booking->code,
                    'total_huespedes' => $booking->guest,
                    'adultos' => $desglose['adultos'],
                    'ninos' => $desglose['ninos'],
                    'texto' => $desglose['texto']
                ],
                'code' => 200
            ];

            return response()->json($respuesta, 200);

        } catch (\Exception $e) {
            Log::error("REDA Booking Error (getHuespedesInfo): " . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
                'mensaje_usuario' => __('Error al obtener el desglose de huéspedes'),
                'respuesta' => '',
                'code' => 500
            ], 500);
        }
    }

    /**
     * Obtiene el conteo de reservaciones activas para el usuario autenticado.
     * Considera las categorías:
     * 1. Actual (Status: Accepted y en curso)
     * 2. Próximamente (Status: Accepted y futura)
     * 3. Pendiente (Status: Pending o processing)
     * 
     * @return \Illuminate\Http\JsonResponse
     */
    public function getCountActiveBookings()
    {
        try {
            if (!Auth::check()) {
                return response()->json([
                    'success' => true,
                    'message' => 'User not authenticated',
                    'mensaje_usuario' => '',
                    'respuesta' => 0,
                    'code' => 200
                ], 200);
            }

            $userId = Auth::id();
            $today = date('Y-m-d');

            // Lógica refinada para coincidir con las vistas de "Mis Viajes":
            // - 'Accepted' con end_date >= hoy cubre tanto "Actual" como "Próximamente".
            // - 'Pending' y 'processing' cubren "Pendiente".
            $count = Bookings::where('user_id', $userId)
                ->where(function($query) use ($today) {
                    $query->where(function($q) use ($today) {
                        $q->where('status', 'Accepted')
                          ->where('end_date', '>=', $today);
                    })
                    ->orWhereIn('status', ['Pending', 'processing']);
                })
                ->count();

            $respuesta = [
                'success' => true,
                'message' => __('Conteo de reservaciones (Actual, Próximamente, Pendiente) obtenido correctamente'),
                'mensaje_usuario' => '',
                'respuesta' => $count,
                'code' => 200
            ];

            return response()->json($respuesta, 200);

        } catch (\Exception $e) {
            Log::error("REDA Booking Error (getCount): " . $e->getMessage());
            $respuesta = [
                'success' => false,
                'message' => $e->getMessage(),
                'mensaje_usuario' => __('Error al obtener el conteo de viajes'),
                'respuesta' => 0,
                'code' => 500
            ];
            return response()->json($respuesta, $respuesta['code']);
        }
    }

    /**
     * Obtiene los datos de las reservaciones que tienen algún pago registrado.
     * Se considera pagada si transaction_id no está vacío, payment_method_id > 0
     * o si el status es 'Accepted' o 'Processing'.
     * 
     * @return \Illuminate\Http\JsonResponse
     */
    public function getPaidBookingIds()
    {
        try {
            if (!Auth::check()) {
                return response()->json([
                    'success' => true,
                    'message' => 'User not authenticated',
                    'mensaje_usuario' => '',
                    'respuesta' => ['items' => []],
                    'code' => 200
                ], 200);
            }

            $userId = Auth::id();
            
            $bookings = Bookings::with('properties')
                ->where('user_id', $userId)
                ->where(function($query) {
                    $query->where(function($q) {
                        $q->where('transaction_id', '!=', '')
                          ->where('transaction_id', '!=', ' ')
                          ->whereNotNull('transaction_id');
                    })
                    ->orWhere('payment_method_id', '>', 0)
                    ->orWhereIn('status', ['Accepted', 'Processing']);
                })
                ->get();

            $elementos = $bookings->map(function($b) {
                return [
                    'id' => $b->id,
                    'code' => $b->code,
                    'property_name' => optional($b->properties)->name,
                    'start_date' => date('M d, Y', strtotime($b->start_date)),
                    'end_date' => date('M d, Y', strtotime($b->end_date))
                ];
            });

            $respuesta = [
                'success' => true,
                'message' => __('Listado de reservaciones pagadas obtenido'),
                'mensaje_usuario' => '',
                'respuesta' => [
                    'items' => $elementos
                ],
                'code' => 200
            ];

            return response()->json($respuesta, 200);

        } catch (\Exception $e) {
            Log::error("REDA Booking Error (getPaidBookingIds): " . $e->getMessage());
            $respuesta = [
                'success' => false,
                'message' => $e->getMessage(),
                'mensaje_usuario' => __('Error al obtener reservaciones pagadas'),
                'respuesta' => ['items' => []],
                'code' => 500
            ];
            return response()->json($respuesta, $respuesta['code']);
        }
    }
}
