<?php

/** Resuelve plantillas con datos de reserva y prepara textos de mediación en texto plano. */
namespace Reda\RedaAlojamiento\Services;

use App\Models\Properties;
use App\Models\Bookings;
use App\Models\Country;
use DateTimeImmutable;
use Illuminate\Support\Facades\Auth;
use InvalidArgumentException;
use Modules\Gateway\Entities\Gateway;
use Reda\RedaAlojamiento\Models\PlantillaTexto;
use Reda\RedaAlojamiento\Models\Reserva\ReservaHuesped;

class PlantillasTextoService
{
    /**
     * Resuelve la reserva, formatea sus fechas para el mensaje inicial y selecciona sus plantillas.
     * También entrega variables de pago actualizables y distingue los métodos de demostración.
     */
    public function opcionesPago(bool $usarDatosPago = false): array
    {
        $propiedad = Properties::with('users')->findOrFail(session('payment_property_id'));
        $anfitrion = $propiedad->users;
        $huesped = Auth::user();
        $adultos = session('payment_adultos', session('payment_number_of_guests'));
        $ninos = session('payment_ninos', 0);
        if (session('payment_booking_id')) {
            $reserva = Bookings::where('user_id', $huesped->id)
                ->where('property_id', $propiedad->id)
                ->findOrFail(session('payment_booking_id'));
            $desglose = reda_obtener_desglose_huespedes($reserva);
            $adultos = $desglose['adultos'];
            $ninos = $desglose['ninos'];
        }
        $variables = [
            '{anfitrion}' => trim(($anfitrion->first_name ?? '') . ' ' . ($anfitrion->last_name ?? '')),
            '{huesped}' => trim(($huesped->first_name ?? '') . ' ' . ($huesped->last_name ?? '')),
            '{alojamiento}' => $propiedad->name,
            '{llegada}' => $usarDatosPago ? (string) session('payment_checkin') : $this->formatearFechaReserva((string) session('payment_checkin')),
            '{salida}' => $usarDatosPago ? (string) session('payment_checkout') : $this->formatearFechaReserva((string) session('payment_checkout')),
            '{adultos}' => (string) $adultos,
            '{ninos}' => (string) $ninos,
            '{total_personas}' => (string) ((int) $adultos + (int) $ninos),
        ];

        $pais = __('No seleccionado');
        $metodoPago = __('No seleccionado');
        if ($usarDatosPago && session('payment_country')) {
            $pais = Country::where('short_name', session('payment_country'))->firstOrFail()->name;
        }
        if ($usarDatosPago && session('payment_method')) {
            $metodoPago = __(Gateway::where('alias', session('payment_method'))->firstOrFail()->name);
            if (\Reda\RedaAlojamiento\Http\Controllers\General\RedaPaymentController::pagosDemostracionHabilitados()
                && session('payment_method') === 'directbanktransfer') {
                if (session('reda_metodo_pago_demo') === 'pago_movil') {
                    $metodoPago = __('Pago móvil Venezuela');
                } elseif (session('reda_metodo_pago_demo') === 'transferencia') {
                    $metodoPago = __('Transferencia bancaria nacional');
                }
            }
        }
        $variablesPago = ['{pais}' => $pais, '{metodo_pago}' => $metodoPago];

        $contexto = $usarDatosPago ? PlantillaTexto::CONTEXTO_PAGO : PlantillaTexto::CONTEXTO_RESERVA;
        return PlantillaTexto::where('contexto', $contexto)
            ->orderBy('orden')->orderBy('id')->get()
            ->map(function (PlantillaTexto $plantilla) use ($variables, $variablesPago) {
                $texto = strtr($this->textoPlano($plantilla->contenido), $variables);
                return [
                    'id' => $plantilla->id,
                    'nombre' => $plantilla->nombre,
                    'texto' => strtr($texto, $variablesPago),
                    'texto_con_variables_pago' => $texto,
                    'pais' => $variablesPago['{pais}'],
                    'metodo_pago' => $variablesPago['{metodo_pago}'],
                ];
            })->all();
    }

    /** Devuelve respuestas de mediación con los datos disponibles de su reserva. */
    public function opcionesMediacion(?Bookings $reserva): array
    {
        return $this->opcionesTextoPlano(PlantillaTexto::CONTEXTO_MEDIACION, $reserva);
    }

    /** Devuelve solicitudes de información con los datos disponibles de su reserva. */
    public function opcionesSolicitudInformacion(?Bookings $reserva): array
    {
        return $this->opcionesTextoPlano(PlantillaTexto::CONTEXTO_SOLICITUD_INFORMACION, $reserva);
    }

    /** Omite plantillas que requieran datos inexistentes y sustituye los demás marcadores. */
    private function opcionesTextoPlano(string $contexto, ?Bookings $reserva): array
    {
        $plantillas = PlantillaTexto::where('contexto', $contexto)->orderBy('orden')->orderBy('id')->get();
        $textos = $plantillas->map(fn (PlantillaTexto $plantilla) => $this->textoPlano($plantilla->contenido));
        $patron = '/\{(?:anfitrion|huesped|alojamiento|llegada|salida|adultos|ninos|total_personas|pais|metodo_pago)\}/';
        preg_match_all($patron, $textos->implode("\n"), $coincidencias);
        $variables = $this->datosReservaMediacion($reserva, array_unique($coincidencias[0]));
        $opciones = [];
        foreach ($plantillas as $indice => $plantilla) {
            $texto = $textos[$indice];
            preg_match_all($patron, $texto, $marcadores);
            if (array_diff($marcadores[0], array_keys($variables))) {
                continue;
            }
            $opciones[] = ['id' => $plantilla->id, 'nombre' => $plantilla->nombre, 'texto' => strtr($texto, $variables)];
        }
        return $opciones;
    }

    /** Obtiene solo los datos persistidos solicitados, sin fabricar valores ausentes. */
    private function datosReservaMediacion(?Bookings $reserva, array $requeridos): array
    {
        if (!$reserva || !$requeridos) {
            return [];
        }
        $datos = [];
        foreach (['{anfitrion}' => 'host', '{huesped}' => 'users'] as $marcador => $relacion) {
            if (in_array($marcador, $requeridos, true)) {
                $usuario = $reserva->{$relacion};
                $nombre = trim(($usuario->first_name ?? '') . ' ' . ($usuario->last_name ?? ''));
                if ($nombre !== '') $datos[$marcador] = $nombre;
            }
        }
        if (in_array('{alojamiento}', $requeridos, true) && trim((string) ($reserva->properties->name ?? '')) !== '') {
            $datos['{alojamiento}'] = $reserva->properties->name;
        }
        foreach (['{llegada}' => 'start_date', '{salida}' => 'end_date'] as $marcador => $campo) {
            if (!in_array($marcador, $requeridos, true)) continue;
            $valor = (string) $reserva->{$campo};
            $fecha = DateTimeImmutable::createFromFormat('!Y-m-d', $valor);
            if ($fecha && $fecha->format('Y-m-d') === $valor) $datos[$marcador] = $fecha->format('d/m/Y');
        }
        if (array_intersect(['{adultos}', '{ninos}', '{total_personas}'], $requeridos)) {
            $desglose = ReservaHuesped::where('reserva_id', $reserva->id)->first();
            $detalles = $desglose ? null : $reserva->booking_details;
            $adultos = $desglose ? $desglose->adultos : ($detalles->firstWhere('field', 'adultos')->value ?? null);
            $ninos = $desglose ? $desglose->ninos : ($detalles->firstWhere('field', 'ninos')->value ?? null);
            if ($adultos !== null && preg_match('/^\d+$/', (string) $adultos)) $datos['{adultos}'] = (string) (int) $adultos;
            if ($ninos !== null && preg_match('/^\d+$/', (string) $ninos)) $datos['{ninos}'] = (string) (int) $ninos;
            if (isset($datos['{adultos}'], $datos['{ninos}'])) {
                $datos['{total_personas}'] = (string) ((int) $datos['{adultos}'] + (int) $datos['{ninos}']);
            } elseif ((int) $reserva->guest > 0) {
                $datos['{total_personas}'] = (string) (int) $reserva->guest;
            }
        }
        if (in_array('{pais}', $requeridos, true)) {
            $codigo = $reserva->booking_details->firstWhere('field', 'country')->value ?? null;
            if ($codigo) {
                $pais = Country::where('short_name', $codigo)->value('name');
                if ($pais !== null && trim($pais) !== '') $datos['{pais}'] = $pais;
            }
        }
        if (in_array('{metodo_pago}', $requeridos, true)) {
            $pasarela = $reserva->payment_methods;
            $nombre = $pasarela->name ?? null;
            if (($pasarela->alias ?? null) === 'directbanktransfer') {
                $subtipo = $reserva->booking_details->firstWhere('field', 'reda_metodo_pago_demo')->value ?? null;
                if ($subtipo === 'pago_movil') $nombre = __('Pago móvil Venezuela');
                elseif ($subtipo === 'transferencia') $nombre = __('Transferencia bancaria nacional');
                elseif ($subtipo !== null && $subtipo !== '') $nombre = null;
            }
            if ($nombre !== null && trim($nombre) !== '') $datos['{metodo_pago}'] = __($nombre);
        }
        return $datos;
    }

    /** Convierte fechas ISO o regionales a día/mes/año sin cambiar el día calendario. */
    private function formatearFechaReserva(string $fecha): string
    {
        if ($fecha === '') {
            return '';
        }

        foreach (array_unique(['Y-m-d', setDateForFront(), 'd-m-Y', 'd/m/Y']) as $formato) {
            $fechaInterpretada = DateTimeImmutable::createFromFormat('!' . $formato, $fecha);
            if ($fechaInterpretada && $fechaInterpretada->format($formato) === $fecha) {
                return $fechaInterpretada->format('d/m/Y');
            }
        }

        throw new InvalidArgumentException('Formato de fecha de reserva no reconocido.');
    }

    /** Conserva saltos y viñetas al convertir el HTML del editor a texto sin etiquetas. */
    public function textoPlano(?string $contenido): string
    {
        $contenido = preg_replace('/<\s*br\s*\/?\s*>/i', "\n", $contenido ?? '');
        $contenido = preg_replace('/<\s*li(?:\s[^>]*)?>/i', "\n• ", $contenido);
        $contenido = preg_replace('/<\/\s*(?:p|div|li|ul|ol|h[1-6])\s*>/i', "\n", $contenido);
        $texto = html_entity_decode(strip_tags($contenido), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        return trim(preg_replace("/\n{3,}/", "\n\n", str_replace("\r", '', $texto)));
    }
}
