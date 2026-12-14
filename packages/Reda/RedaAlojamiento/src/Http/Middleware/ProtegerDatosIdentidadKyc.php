<?php

/**
 * Resumen: Middleware "kyc.datos_identidad" (ProtegerDatosIdentidadKyc). En el envío del formulario de perfil
 * (POST users/profile) restituye los valores guardados de los campos de identidad que DatosIdentidadKyc
 * mantiene bloqueados (nombre, apellido y fecha de nacimiento) cuando el usuario tiene la identidad verificada.
 * Así el UserController original no cambia: recibe siempre los datos guardados, aunque el navegador envíe otros
 * (formulario manipulado, controles habilitados desde la consola o petición directa).
 * No interviene en peticiones GET, sin usuario autenticado, en el panel administrativo ni con la protección apagada.
 * Se añade a la ruta desde el ServiceProvider.
 *
 * @package    Reda\RedaAlojamiento
 * @subpackage Http\Middleware
 * @author     REDA Tech Team
 * @version    1.0.0
 */

namespace Reda\RedaAlojamiento\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Reda\RedaAlojamiento\Services\Kyc\DatosIdentidadKyc;
use Symfony\Component\HttpFoundation\Response;

class ProtegerDatosIdentidadKyc
{
    public const ALIAS = 'kyc.datos_identidad';

    public function __construct(private readonly DatosIdentidadKyc $datosIdentidad)
    {
    }

    /**
     * Reemplaza en la petición los campos bloqueados por los valores guardados del usuario.
     */
    public function handle(Request $peticion, Closure $siguiente): Response
    {
        $usuario = Auth::guard('users')->user();

        if (!$peticion->isMethod('POST') || !$usuario) {
            return $siguiente($peticion);
        }

        $campos = $this->datosIdentidad->camposBloqueados((int) $usuario->getAuthIdentifier());

        if ($campos === []) {
            return $siguiente($peticion);
        }

        $valores = [];

        if (in_array(DatosIdentidadKyc::CAMPO_NOMBRES, $campos, true)) {
            $valores['first_name'] = (string) $usuario->first_name;
            $valores['last_name'] = (string) $usuario->last_name;
        }

        if (in_array(DatosIdentidadKyc::CAMPO_FECHA_NACIMIENTO, $campos, true)) {
            $fecha = $this->datosIdentidad->fechaNacimientoGuardada((int) $usuario->getAuthIdentifier());

            if ($fecha !== null) {
                [$valores['birthday_year'], $valores['birthday_month'], $valores['birthday_day']] = $fecha;
            }
        }

        // Un valor enviado como arreglo también cuenta como intento de cambio (no se convierte a texto)
        $intento = array_filter(
            $valores,
            function ($valor, $campo) use ($peticion) {
                $enviado = $peticion->input($campo);

                return !is_scalar($enviado) || (string) $enviado !== (string) $valor;
            },
            ARRAY_FILTER_USE_BOTH
        );

        if ($intento !== []) {
            Log::info('KYC: se ignoró un cambio de datos de identidad en el perfil de un usuario verificado.', [
                'usuario_id' => (int) $usuario->getAuthIdentifier(),
                'campos' => array_keys($intento),
            ]);
        }

        $peticion->merge($valores);

        return $siguiente($peticion);
    }
}
