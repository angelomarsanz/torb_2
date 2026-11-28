<?php

/** Expone los reinicios de pruebas en desarrollo e informa sobre adjuntos pendientes. */

namespace Reda\RedaAlojamiento\Http\Controllers\Admin\Disputa;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Reda\RedaAlojamiento\Services\ReinicioMediacionesService;
use Reda\RedaAlojamiento\Services\ReinicioReservacionesService;
use Throwable;

class ReinicioMediacionesController extends Controller
{
    /** Verifica la habilitación explícita y el rol 1 en cada petición. */
    private function autorizar(): void
    {
        abort_unless(config('reda-alojamiento.reinicio_mediaciones_habilitado') === true
            && app()->environment(['local', 'development', 'dev']), 404);
        $admin = Auth::guard('admin')->user();
        abort_unless($admin && DB::table('role_admin')->where('admin_id', $admin->id)->where('role_id', 1)->exists(), 403);
    }

    /** Presenta la herramienta y las cuentas elegibles para selección voluntaria. */
    public function index(ReinicioMediacionesService $servicio)
    {
        $this->autorizar();
        $usuarios = $servicio->usuariosElegibles()->select('users.id', 'users.first_name', 'users.last_name', 'users.email')
            ->orderBy('users.id')->get();
        $reinicioCompleto = false;
        return view('reda-alojamiento::admin.disputa.reinicio_mediaciones', compact('usuarios', 'reinicioCompleto'));
    }

    /** Presenta la variante conjunta con la misma selección voluntaria de cuentas. */
    public function indexReservaciones(ReinicioMediacionesService $servicio)
    {
        $this->autorizar();
        $usuarios = $servicio->usuariosElegibles()->select('users.id', 'users.first_name', 'users.last_name', 'users.email')
            ->orderBy('users.id')->get();
        $reinicioCompleto = true;
        return view('reda-alojamiento::admin.disputa.reinicio_mediaciones', compact('usuarios', 'reinicioCompleto'));
    }

    /** Valida la confirmación y distingue los datos reiniciados de los adjuntos pendientes. */
    public function reiniciar(Request $solicitud, ReinicioMediacionesService $servicio)
    {
        return $this->procesar($solicitud, $servicio, null);
    }

    /** Solicita el reinicio conjunto bajo las mismas restricciones de acceso. */
    public function reiniciarReservaciones(Request $solicitud, ReinicioMediacionesService $servicio, ReinicioReservacionesService $reservaciones)
    {
        return $this->procesar($solicitud, $servicio, $reservaciones);
    }

    /** Valida la frase exacta y ejecuta la variante elegida dentro del mismo bloqueo. */
    private function procesar(Request $solicitud, ReinicioMediacionesService $servicio, ?ReinicioReservacionesService $reservaciones)
    {
        $this->autorizar();
        $frase = $reservaciones
            ? 'Estoy seguro de reiniciar las reservaciones y mediaciones'
            : 'Estoy seguro de reiniciar las mediaciones';
        $validador = Validator::make($solicitud->all(), [
            'confirmacion' => ['required', 'string', 'in:' . $frase],
            'usuarios' => ['nullable', 'array'],
            'usuarios.*' => ['required', 'integer', 'distinct', 'min:1'],
        ]);
        $datosOriginales = [];
        if (str_starts_with((string) $solicitud->header('Content-Type'), 'application/x-www-form-urlencoded')) {
            parse_str($solicitud->getContent(), $datosOriginales);
        }
        if ($validador->fails() || ($datosOriginales['confirmacion'] ?? null) !== $frase) {
            return response()->json([
                'success' => false,
                'message' => __('Error de validación'),
                'mensaje_usuario' => __('Escriba la frase de confirmación exactamente.'),
                'respuesta' => $validador->errors(),
                'code' => 422,
            ], 422);
        }
        $datos = $validador->validated();
        try {
            $operacion = $reservaciones ? fn () => $reservaciones->reiniciar($servicio) : null;
            $resultado = $servicio->reiniciar(array_map('intval', $datos['usuarios'] ?? []), $operacion);
            if ($reservaciones) {
                clearCache('.calc.property_price');
            }
            $pendientes = $resultado['adjuntosPendientes'];
            Log::warning('Reinicio de pruebas ejecutado por administrador ID ' . Auth::guard('admin')->id() . ': ' . print_r($resultado, true));
            return response()->json([
                'success' => true,
                'message' => $pendientes ? __('Hay adjuntos pendientes') : __('Reinicio completado'),
                'mensaje_usuario' => $pendientes
                    ? __('El reinicio se completó, pero algunos archivos adjuntos no pudieron eliminarse. Revise los permisos y el registro del servidor; los archivos pendientes se conservan para su revisión.')
                    : ($reservaciones ? __('El reinicio de reservaciones y mediaciones terminó.') : __('El reinicio terminó. Los mensajes históricos ambiguos se conservaron.')),
                'respuesta' => $resultado,
                'code' => 200,
            ], 200);
        } catch (Throwable $error) {
            Log::error('Error en reinicio de mediaciones: ' . $error->getMessage());
            return response()->json([
                'success' => false,
                'message' => __('Error al reiniciar mediaciones'),
                'mensaje_usuario' => __('No se pudo completar el reinicio. Revise el registro y actualice la página antes de volver a intentarlo; los datos podrían haberse reiniciado parcialmente.'),
                'respuesta' => $error->getMessage(),
                'code' => 500,
            ], 500);
        }
    }
}
