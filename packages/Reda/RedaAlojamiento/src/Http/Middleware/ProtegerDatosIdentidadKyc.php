<?php

/**
 * Resumen: Middleware "kyc.datos_identidad" (ProtegerDatosIdentidadKyc). En el envío del formulario de perfil
 * (POST users/profile) restituye los valores guardados de los campos de identidad que DatosIdentidadKyc
 * mantiene bloqueados (nombre, apellido y fecha de nacimiento) cuando el usuario tiene la identidad verificada.
 * Así el UserController original no cambia: recibe siempre los datos guardados, aunque el navegador envíe otros
 * (formulario manipulado, controles habilitados desde la consola o petición directa).
 * También valida y normaliza el tipo y el número de documento del perfil (details[tipo_documento_identidad] y
 * details[numero_documento_identidad]) para cualquier usuario: si el par es inválido, vuelve al formulario con el
 * mensaje de error sin guardar nada; si es válido, deja el número sin espacios sobrantes y en mayúsculas.
 * No interviene en peticiones GET, sin usuario autenticado ni en el panel administrativo; la restitución de los
 * campos bloqueados se apaga con KYC_BLOQUEAR_DATOS_IDENTIDAD=false (la validación del documento sigue activa).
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
        $documento = null;

        if (in_array(DatosIdentidadKyc::CAMPO_DOCUMENTO, $campos, true)) {
            // Documento bloqueado: se restituye el guardado (ya es válido)
            $documento = $this->datosIdentidad->documentoGuardado((int) $usuario->getAuthIdentifier());
        } else {
            $detalles = $peticion->input('details');
            $detalles = is_array($detalles) ? $detalles : [];
            $tipo = $detalles[DatosIdentidadKyc::DETALLE_TIPO] ?? '';
            $numero = $detalles[DatosIdentidadKyc::DETALLE_NUMERO] ?? '';

            if (!is_scalar($tipo) || !is_scalar($numero)) {
                return $this->rechazar(__('El tipo de documento no es válido.'));
            }

            $tipo = trim((string) $tipo);
            $numero = $this->datosIdentidad->normalizarNumero((string) $numero);
            $error = $this->datosIdentidad->errorDocumento($tipo, $numero);

            if ($error !== null) {
                return $this->rechazar($error);
            }

            if ($tipo !== '') {
                $peticion->merge(['details' => array_merge($detalles, [
                    DatosIdentidadKyc::DETALLE_TIPO => $tipo,
                    DatosIdentidadKyc::DETALLE_NUMERO => $numero,
                ])]);
            }
        }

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

        if ($documento !== null) {
            $valores['details'] = array_merge(is_array($peticion->input('details')) ? $peticion->input('details') : [], [
                DatosIdentidadKyc::DETALLE_TIPO => $documento['tipo'],
                DatosIdentidadKyc::DETALLE_NUMERO => $documento['numero'],
            ]);
        }

        // Un valor enviado como arreglo también cuenta como intento de cambio (no se convierte a texto)
        $detallesEnviados = $peticion->input('details');
        $detallesEnviados = is_array($detallesEnviados) ? $detallesEnviados : [];
        $intento = array_filter(
            $valores,
            function ($valor, $campo) use ($peticion, $detallesEnviados) {
                if ($campo === 'details') {
                    foreach ([DatosIdentidadKyc::DETALLE_TIPO, DatosIdentidadKyc::DETALLE_NUMERO] as $detalle) {
                        $enviado = $detallesEnviados[$detalle] ?? '';
                        if ($enviado !== '' && (!is_scalar($enviado) || (string) $enviado !== (string) $valor[$detalle])) {
                            return true;
                        }
                    }

                    return false;
                }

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

    /**
     * Vuelve al perfil con el mensaje de error en el formato que muestra la vista original.
     */
    private function rechazar(string $mensaje): Response
    {
        return redirect('users/profile')
            ->with('message', $mensaje)
            ->with('alert-class', 'alert-danger');
    }
}
