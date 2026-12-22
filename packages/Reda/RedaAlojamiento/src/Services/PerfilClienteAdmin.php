<?php

/**
 * Resumen: Datos del perfil de un cliente que el administrador puede corregir desde /admin/edit-customer/{id} y que
 * el formulario original no cubre porque viven en user_details: género, dónde vive, fecha de nacimiento,
 * descripción, tipo de documento y número de documento. Entrega los valores guardados (para precargar el
 * formulario), valida lo enviado y lo guarda. Lo usan el middleware GuardarPerfilClienteAdmin y la vista del admin.
 *
 * A diferencia del perfil del usuario, el administrador puede corregir también los datos de identidad de un
 * cliente verificado (nombres, fecha de nacimiento y documento): no se aplica el bloqueo del KYC. Un campo enviado
 * vacío borra el dato (salvo la fecha de nacimiento, que el perfil exige y por eso solo se reemplaza).
 *
 * @package    Reda\RedaAlojamiento
 * @subpackage Services
 * @author     REDA Tech Team
 * @version    1.0.0
 */

namespace Reda\RedaAlojamiento\Services;

use App\Models\UserDetails;
use Illuminate\Support\Facades\DB;
use Reda\RedaAlojamiento\Services\Kyc\DatosIdentidadKyc;

class PerfilClienteAdmin
{
    /** Clave del formulario => campo de user_details. */
    private const CAMPOS = [
        'genero'           => 'gender',
        'vive'             => 'live',
        'fecha_nacimiento' => 'date_of_birth',
        'descripcion'      => 'about',
        'tipo_documento'   => DatosIdentidadKyc::DETALLE_TIPO,
        'numero_documento' => DatosIdentidadKyc::DETALLE_NUMERO,
    ];

    public const GENEROS = ['Male', 'Female', 'Other'];

    public function __construct(private readonly DatosIdentidadKyc $datosIdentidad)
    {
    }

    /**
     * Valores guardados del cliente y opciones de los desplegables para dibujar los campos.
     * La fecha se entrega como AAAA-MM-DD (formato del campo de fecha del navegador).
     *
     * @return array{tipos: array<int, array{clave: string, etiqueta: string}>, generos: array<int, string>, valores: array<string, string>}
     */
    public function datosParaFormulario(int $usuarioId): array
    {
        $guardados = UserDetails::where('user_id', $usuarioId)
            ->whereIn('field', array_values(self::CAMPOS))
            ->pluck('value', 'field');

        $valores = [];

        foreach (self::CAMPOS as $clave => $campo) {
            $valores[$clave] = (string) ($guardados[$campo] ?? '');
        }

        $fecha = $this->partesFecha($valores['fecha_nacimiento']);
        $valores['fecha_nacimiento'] = $fecha ? sprintf('%04d-%02d-%02d', ...$fecha) : '';

        $tipos = [];

        foreach ($this->datosIdentidad->tiposDocumento() as $clave => $etiqueta) {
            $tipos[] = ['clave' => $clave, 'etiqueta' => $etiqueta];
        }

        return ['tipos' => $tipos, 'generos' => self::GENEROS, 'valores' => $valores];
    }

    /**
     * Valida y normaliza lo enviado. Solo se consideran las claves presentes.
     *
     * @param  mixed $enviado Valor de perfil_cliente de la petición.
     * @return array{errores: array<int, string>, datos: array<string, string>} datos: campo de user_details => valor.
     */
    public function validar(mixed $enviado): array
    {
        $errores = [];
        $datos = [];

        if (!is_array($enviado)) {
            return ['errores' => [], 'datos' => []];
        }

        foreach (array_keys(self::CAMPOS) as $clave) {
            if (array_key_exists($clave, $enviado) && !is_scalar($enviado[$clave]) && $enviado[$clave] !== null) {
                return ['errores' => [__('Los datos del perfil no son válidos.')], 'datos' => []];
            }
        }

        $texto = fn (string $clave): string => trim(strip_tags((string) ($enviado[$clave] ?? '')));

        if (array_key_exists('genero', $enviado)) {
            $genero = $texto('genero');

            if ($genero !== '' && !in_array($genero, self::GENEROS, true)) {
                $errores[] = __('El género no es válido.');
            } else {
                $datos['gender'] = $genero;
            }
        }

        if (array_key_exists('vive', $enviado)) {
            $vive = $texto('vive');

            if (mb_strlen($vive) > 255) {
                $errores[] = __('El lugar donde vive no puede tener más de 255 caracteres.');
            } else {
                $datos['live'] = $vive;
            }
        }

        if (array_key_exists('descripcion', $enviado)) {
            $descripcion = $texto('descripcion');

            if (mb_strlen($descripcion) > 5000) {
                $errores[] = __('La descripción no puede tener más de 5000 caracteres.');
            } else {
                $datos['about'] = $descripcion;
            }
        }

        if (array_key_exists('fecha_nacimiento', $enviado) && $texto('fecha_nacimiento') !== '') {
            $fecha = $this->partesFecha($texto('fecha_nacimiento'));

            if ($fecha === null || $fecha[0] < 1900 || mktime(0, 0, 0, $fecha[1], $fecha[2], $fecha[0]) > time()) {
                $errores[] = __('La fecha de nacimiento no es válida.');
            } else {
                // Mismo formato que guarda el perfil del usuario: año-mes-día sin ceros
                $datos['date_of_birth'] = $fecha[0] . '-' . $fecha[1] . '-' . $fecha[2];
            }
        }

        if (array_key_exists('tipo_documento', $enviado) || array_key_exists('numero_documento', $enviado)) {
            $tipo = $texto('tipo_documento');
            $numero = $this->datosIdentidad->normalizarNumero($texto('numero_documento'));
            $error = $this->datosIdentidad->errorDocumento($tipo, $numero);

            if ($error !== null) {
                $errores[] = $error;
            } else {
                $datos[DatosIdentidadKyc::DETALLE_TIPO] = $tipo;
                $datos[DatosIdentidadKyc::DETALLE_NUMERO] = $numero;
            }
        }

        return ['errores' => $errores, 'datos' => $errores === [] ? $datos : []];
    }

    /**
     * Guarda los datos ya validados. Un valor vacío borra el dato, salvo la fecha de nacimiento (nunca llega vacía).
     *
     * @param  array<string, string> $datos Campo de user_details => valor (salida de validar()).
     * @return array<int, string> Campos modificados (nombres de user_details, sin valores).
     */
    public function guardar(int $usuarioId, array $datos): array
    {
        $modificados = [];

        DB::transaction(function () use ($usuarioId, $datos, &$modificados) {
            foreach ($datos as $campo => $valor) {
                $actual = UserDetails::where('user_id', $usuarioId)->where('field', $campo)->value('value');

                if ((string) $actual === (string) $valor) {
                    continue;
                }

                if ($valor === '') {
                    UserDetails::where('user_id', $usuarioId)->where('field', $campo)->delete();
                } else {
                    UserDetails::updateOrCreate(['user_id' => $usuarioId, 'field' => $campo], ['value' => $valor]);
                }

                $modificados[] = $campo;
            }
        });

        return $modificados;
    }

    /**
     * Año, mes y día de un texto AAAA-M-D o AAAA-MM-DD válido, o null.
     *
     * @return array{0: int, 1: int, 2: int}|null
     */
    private function partesFecha(string $texto): ?array
    {
        if (!preg_match('/^(\d{4})-(\d{1,2})-(\d{1,2})$/', trim($texto), $p)) {
            return null;
        }

        [$anio, $mes, $dia] = [(int) $p[1], (int) $p[2], (int) $p[3]];

        return checkdate($mes, $dia, $anio) ? [$anio, $mes, $dia] : null;
    }
}
